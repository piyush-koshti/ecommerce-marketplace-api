<?php

namespace App\Services;

use App\Models\User;
use App\Support\IsolatedSimulation;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GiftVouchers
{
    public function __construct(private VoucherLedger $ledger) {}

    public const PREVIEW = 'voucher_test';

    public function approveSynthetic(User $finance, int $id, string $reference): void
    {
        IsolatedSimulation::ensure();
        DB::transaction(function () use ($finance, $id, $reference): void {
            $this->authorizeFinance($finance);
            $draft = DB::table('gift_vouchers')->lockForUpdate()->find($id);
            abort_unless($draft && ! $draft->enabled && $draft->revision === 1 && $draft->expires_on >= today()->toDateString(), 409);
            $requester = User::findOrFail($draft->actor_id);
            abort_unless(! $requester->is($finance) && $requester->canEnterAdministration() && $requester->hasRole('super_admin') && $requester->hasAdminPermission('finance.reconcile'), 403);
            $recipient = User::where('email', Crypt::decryptString($draft->recipient))->whereNotNull('email_verified_at')->whereNull('suspended_at')->lockForUpdate()->firstOrFail();
            $funding = DB::table('voucher_funding_references')->where('reference', $reference)->where('synthetic', true)
                ->where('source', 'marketplace')->where('currency', 'INR')->where('approved_at', '<=', now())->whereNull('voucher_id')->lockForUpdate()->first();
            abort_unless($funding && $draft->currency === 'INR' && $draft->value_minor > 0 && $funding->amount_minor === $draft->value_minor && ! $funding->cancelled_at && ! $funding->claimed_at && ! $funding->approver_id && ! $funding->recipient_id, 409);
            DB::table('voucher_funding_references')->where('id', $funding->id)->update([
                'voucher_id' => $id, 'recipient_id' => $recipient->id, 'approver_id' => $finance->id, 'liability_owner' => 'marketplace', 'updated_at' => now(),
            ]);
            DB::table('gift_vouchers')->where('id', $id)->update(['enabled' => true, 'synthetic' => true, 'revision' => 2, 'updated_at' => now()]);
            $this->ledger->record($finance, $id, $funding->id, 'funding', 'funding:'.$funding->reference, $draft->value_minor, 0);
            $this->ledger->record($finance, $id, $funding->id, 'issued', 'issued:'.$id, $draft->value_minor, $draft->value_minor);
            $this->notifyRecipient($recipient);
            $this->audit($finance, $id, 'approved');
        });
    }

    private function notifyRecipient(User $recipient): void
    {
        $recipient->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'marketplace.voucher',
            'data' => ['event' => 'voucher_available', 'message' => 'A test voucher is available in My orders.']]);
    }

    public function recoverSynthetic(User $finance, int $id, int $revision): void
    {
        IsolatedSimulation::ensure();
        DB::transaction(function () use ($finance, $id, $revision): void {
            $this->authorizeFinance($finance);
            $voucher = DB::table('gift_vouchers')->where('synthetic', true)->where('enabled', true)->where('revision', $revision)->lockForUpdate()->find($id);
            abort_unless($voucher && $voucher->expires_on >= today()->toDateString() && ! DB::table('gift_voucher_redemptions')->where('voucher_id', $id)->exists(), 409);
            $funding = DB::table('voucher_funding_references')->where('voucher_id', $id)->where('synthetic', true)->whereNotNull('claimed_at')->whereNull('cancelled_at')->lockForUpdate()->first();
            abort_unless($funding, 409);
            $recipient = User::whereKey($funding->recipient_id)->lockForUpdate()->firstOrFail();
            abort_unless($recipient->hasVerifiedEmail() && ! $recipient->suspended_at && $recipient->email === Crypt::decryptString($voucher->recipient), 409);
            DB::table('gift_vouchers')->where('id', $id)->update(['code_hash' => hash('sha256', random_bytes(32)), 'suffix' => '----', 'revision' => $revision + 1, 'updated_at' => now()]);
            DB::table('voucher_funding_references')->where('id', $funding->id)->update(['claimed_at' => null, 'updated_at' => now()]);
            $this->ledger->record($finance, $id, $funding->id, 'recovered', "recover:$id:$revision", 0, 0);
            $this->notifyRecipient($recipient);
            $this->audit($finance, $id, 'recovered');
        });
    }

    private function authorizeFinance(User $actor): void
    {
        abort_unless($actor->canEnterAdministration() && $actor->hasRole('finance_admin') && $actor->hasAdminPermission('finance.reconcile'), 403);
    }

    public function claimSynthetic(User $recipient, int $id): string
    {
        IsolatedSimulation::ensure();

        return DB::transaction(function () use ($recipient, $id): string {
            $voucher = DB::table('gift_vouchers')->where('synthetic', true)->lockForUpdate()->find($id);
            $funding = DB::table('voucher_funding_references')->where('voucher_id', $id)->where('recipient_id', $recipient->id)->where('synthetic', true)->lockForUpdate()->first();
            $user = User::whereKey($recipient->id)->lockForUpdate()->firstOrFail();
            abort_unless($voucher && $funding && $user->hasVerifiedEmail() && ! $user->suspended_at && $user->email === Crypt::decryptString($voucher->recipient), 404);
            $today = today()->toDateString();
            abort_unless($voucher->enabled && $voucher->issue_on <= $today && $voucher->expires_on >= $today && ! $funding->cancelled_at, 409);
            abort_unless(DB::table('voucher_funding_references')->where('id', $funding->id)->whereNull('claimed_at')->update(['claimed_at' => now(), 'updated_at' => now()]) === 1, 409);
            $code = bin2hex(random_bytes(24));
            DB::table('gift_vouchers')->where('id', $id)->update(['code_hash' => hash('sha256', $code), 'suffix' => substr($code, -4), 'revision' => $voucher->revision + 1, 'updated_at' => now()]);
            $this->audit($user, $id, 'claimed');

            return $code;
        });
    }

    public function cancelSynthetic(User $finance, int $id): void
    {
        IsolatedSimulation::ensure();
        DB::transaction(function () use ($finance, $id): void {
            $this->authorizeFinance($finance);
            $voucher = DB::table('gift_vouchers')->where('synthetic', true)->where('enabled', true)->lockForUpdate()->find($id);
            abort_unless($voucher && ! DB::table('gift_voucher_redemptions')->where('voucher_id', $id)->exists(), 409);
            abort_unless(DB::table('voucher_funding_references')->where('voucher_id', $id)->where('synthetic', true)->whereNull('cancelled_at')->update(['cancelled_at' => now(), 'updated_at' => now()]) === 1, 409);
            DB::table('gift_vouchers')->where('id', $id)->update(['enabled' => false, 'revision' => $voucher->revision + 1, 'updated_at' => now()]);
            $issue = DB::table('voucher_ledger_entries')->where('event_key', 'issued:'.$id)->firstOrFail();
            $this->ledger->record($finance, $id, $issue->funding_id, 'cancelled', 'cancel:'.$id, $voucher->value_minor, -$voucher->value_minor, ['original_id' => $issue->id]);
            $this->audit($finance, $id, 'cancelled');
        });
    }

    private function audit(User $actor, int $id, string $event): void
    {
        DB::table('marketplace_audits')->insert(['actor_id' => $actor->id, 'action' => 'synthetic.voucher.'.$event, 'method' => 'TEST', 'entities' => json_encode(['voucher_id' => $id], JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);
    }

    public function eligibleForPreview(int $id, int $revision): bool
    {
        $today = today()->toDateString();

        return DB::table('gift_vouchers')->where('id', $id)->where('revision', $revision)
            ->where('synthetic', true)->where('enabled', true)->where('issue_on', '<=', $today)
            ->where(fn ($query) => $query->whereNull('expires_on')->orWhere('expires_on', '>=', $today))
            ->lockForUpdate()->first(['id']) !== null
            && ! DB::table('gift_voucher_redemptions')->where('voucher_id', $id)->exists();
    }

    public function preview(object $delivery): void
    {
        DB::transaction(function () use ($delivery): void {
            $snapshot = json_decode($delivery->email_snapshot, true, flags: JSON_THROW_ON_ERROR);
            $eligible = $this->eligibleForPreview((int) $delivery->event_key, $snapshot['voucher_revision']);
            $record = DB::table('notice_deliveries')->where('id', $delivery->id)->where('attempts', $delivery->attempts)->where('status', 'sending');
            if (! (clone $record)->lockForUpdate()->first()) {
                return;
            }
            $actor = User::find($delivery->user_id);
            $status = 'suppressed';
            if ($eligible && $actor?->canEnterAdministration() && $actor->hasRole('super_admin') && $actor->hasAdminPermission('finance.reconcile') && $actor->hasAdminPermission('finance.view') && $actor->hasAdminPermission('roles.manage')) {
                DB::table('notice_templates')->where('topic', 'gift_voucher')->where('channel', 'email')->where('id', $snapshot['revision'])->firstOrFail();
                app(CampaignPreview::class)->captureVersion($snapshot['revision']);
                $status = 'simulated';
            }
            $record->update(['status' => $status, 'updated_at' => now()]);
        });
    }

    public function simulate(int $id, int $amount, string $key, ?User $buyer = null, ?int $orderId = null): int
    {
        IsolatedSimulation::ensure();
        abort_unless($amount > 0 && Str::isUuid($key), 422);

        return DB::transaction(function () use ($id, $amount, $key, $buyer, $orderId): int {
            $voucher = DB::table('gift_vouchers')->where('synthetic', true)->lockForUpdate()->find($id);
            abort_unless($voucher, 404);
            $funding = DB::table('voucher_funding_references')->where('voucher_id', $id)->lockForUpdate()->first();
            if ($buyer) {
                abort_unless($funding && $funding->recipient_id === $buyer->id, 404);
                $buyer = User::whereKey($buyer->id)->lockForUpdate()->firstOrFail();
            }
            abort_if($funding && $funding->cancelled_at, 409);
            abort_if($funding && ! $funding->claimed_at, 409);
            if ($funding || $buyer || $orderId) {
                abort_unless($funding && $buyer && $orderId && $funding->recipient_id === $buyer->id && $buyer->hasVerifiedEmail()
                    && ! $buyer->suspended_at && $buyer->email === Crypt::decryptString($voucher->recipient), 404);
                abort_unless($funding->synthetic && ! $funding->cancelled_at && $funding->liability_owner === 'marketplace'
                    && $funding->amount_minor === $voucher->value_minor && $funding->currency === 'INR', 409);
            }
            $key = strtolower($key);
            $journal = DB::table('gift_voucher_redemptions');
            $prior = (clone $journal)->where('request_key', $key)->first();
            if ($prior) {
                abort_unless($prior->voucher_id === $id && $prior->amount_minor === $amount, 409);

                if ($funding) {
                    abort_unless(DB::table('voucher_ledger_entries')->where('event_key', 'redeem:'.$key)->where('order_id', $orderId)->where('voucher_id', $id)->exists(), 409);
                }

                return $prior->remaining_minor;
            }
            $today = today()->toDateString();
            abort_unless($voucher->enabled && $voucher->issue_on <= $today && (! $voucher->expires_on || $voucher->expires_on >= $today), 409);
            $available = $voucher->value_minor - (clone $journal)->where('voucher_id', $id)->sum('amount_minor');
            if ($funding) {
                $available += DB::table('voucher_ledger_entries')->where('voucher_id', $id)->where('kind', 'restored')->sum('delta_minor');
                abort_unless($available === (int) DB::table('voucher_ledger_entries')->where('voucher_id', $id)->sum('delta_minor'), 409);
                $this->ledger->allocate($buyer, $funding, $orderId, $amount, $key);
            }
            $remaining = $available - $amount;
            abort_if($remaining < 0, 409);
            $journal->insert(['voucher_id' => $id, 'request_key' => $key, 'amount_minor' => $amount, 'remaining_minor' => $remaining, 'created_at' => now()]);

            return $remaining;
        });
    }
}
