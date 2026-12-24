<?php

namespace App\Services;

use App\Models\SellerAccount;
use App\Models\SellerOrder;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SettlementReview
{
    public function __construct(private SellerFinance $finance) {}

    public function verifyPayout(int $seller, ?int $statementId, int $additional = 0): void
    {
        if ($statementId === null) {
            return;
        }
        $statement = DB::table('seller_settlements')->where('seller_account_id', $seller)->where('status', 'approved')->lockForUpdate()->find($statementId);
        abort_unless($statement, 409, 'Approved statement required.');
        $entries = DB::table('settlement_entries as e')->where('seller_settlement_id', $statementId)->leftJoin('seller_ledger as l', 'l.id', '=', 'e.ledger_id')->get(['e.ledger_id', 'e.claimed_ledger_id', 'l.seller_account_id', 'l.amount_minor', 'l.commission_minor']);
        abort_unless($this->statementMatches($statement, $entries), 409, 'Statement requires review.');
        $reserved = DB::table('seller_payouts')->where('seller_settlement_id', $statementId)->whereIn('status', ['requested', 'approved'])->sum('amount_minor');
        abort_if($additional > $statement->net_minor - $reserved, 409, 'Statement balance exceeded.');
    }

    public function statementMatches(object $batch, iterable $entries, ?int $expectedCount = null): bool
    {
        if (! in_array($batch->status, ['pending', 'approved', 'rejected'], true)) {
            return false;
        }

        $count = 0;
        $net = 0;
        foreach ($entries as $entry) {
            $expected = $batch->status === 'rejected' ? null : $entry->ledger_id;
            if ($entry->seller_account_id !== $batch->seller_account_id || $entry->claimed_ledger_id !== $expected || $entry->commission_minor === null || $entry->amount_minor === null) {
                return false;
            }
            $count++;
            $net += $entry->amount_minor - $entry->commission_minor;
        }

        return $count > 0 && ($expectedCount === null || $count === $expectedCount) && $net === $batch->net_minor;
    }

    /** @param list<int> $orders */
    public function eligible(int $seller, array $orders, ?int $batch = null, bool $strict = true): Collection
    {
        $claimed = DB::table('settlement_entries as links')->join('seller_ledger as ledger', 'links.claimed_ledger_id', '=', 'ledger.id')
            ->where('ledger.seller_account_id', $seller)->whereIn('ledger.seller_order_id', $orders)
            ->when($batch, fn ($q) => $q->where('links.seller_settlement_id', '!=', $batch))->pluck('ledger.id')->flip();
        $result = collect();
        $issues = [];
        $balance = $this->finance->balance($seller, $issues, function (SellerOrder $order, Collection $entries) use ($orders, $claimed, $result): void {
            if (! in_array($order->id, $orders, true)) {
                return;
            }
            $open = $entries->reject(fn (object $entry) => $claimed->has($entry->id));
            if ($open->isNotEmpty()) {
                $result->put($order->id, ['order' => $order->seller_order_number, 'entries' => $open->pluck('id')->all(), 'amount' => $open->sum('amount_minor'), 'commission' => $open->sum('commission_minor'), 'net' => $open->sum('amount_minor') - $open->sum('commission_minor')]);
            }
        });
        if ($balance['exceptions'] && ! $strict) {
            return collect();
        }
        abort_if($balance['exceptions'], 409, 'Reconcile seller balances before settlement.');

        return $result;
    }

    public function fingerprint(int $seller, Collection $lines): string
    {
        return hash('sha256', json_encode([$seller, $lines->sortKeys()->all()], JSON_THROW_ON_ERROR));
    }

    /** @param list<int> $orders */
    public function prepare(User $actor, int $seller, array $orders, ?string $preview = null): int
    {
        return DB::transaction(function () use ($actor, $seller, $orders, $preview): int {
            abort_if(! $orders || count($orders) > 30, 422);
            $this->lockSeller($actor, $seller);
            $this->lockOrders($seller, $orders);
            $lines = $this->eligible($seller, $orders);
            abort_unless($lines->count() === count($orders), 409, 'An order is no longer eligible or is already included.');
            abort_if($preview !== null && $preview !== $this->fingerprint($seller, $lines), 409, 'Selection changed. Preview the statement again.');
            $id = DB::table('seller_settlements')->insertGetId(['seller_account_id' => $seller, 'created_by' => $actor->id, 'status' => 'pending', 'net_minor' => $lines->sum('net'), 'created_at' => now(), 'updated_at' => now()]);
            foreach ($lines->pluck('entries')->collapse() as $entry) {
                DB::table('settlement_entries')->insert(['seller_settlement_id' => $id, 'ledger_id' => $entry, 'claimed_ledger_id' => $entry]);
            }

            return $id;
        }, 3);
    }

    public function decide(User $actor, int $seller, int $id, string $decision, string $reason): void
    {
        DB::transaction(function () use ($actor, $seller, $id, $decision, $reason): void {
            abort_unless(in_array($decision, ['approved', 'rejected'], true) && filled($reason), 422);
            $this->lockSeller($actor, $seller, $decision === 'approved');
            $batch = DB::table('seller_settlements')->where('seller_account_id', $seller)->lockForUpdate()->find($id);
            abort_unless($batch, 404);
            abort_unless($batch->status === 'pending', 409);
            abort_if($decision === 'approved' && (int) $batch->created_by === $actor->id, 403, 'A different finance reviewer must approve the settlement.');
            $links = DB::table('settlement_entries')->where('seller_settlement_id', $id);
            if ($decision === 'approved') {
                $entries = (clone $links)->join('seller_ledger', 'seller_ledger.id', '=', 'settlement_entries.ledger_id')->orderBy('ledger_id')->lockForUpdate()->get(['ledger_id', 'seller_order_id', 'claimed_ledger_id', 'seller_account_id', 'amount_minor', 'commission_minor']);
                abort_unless($this->statementMatches($batch, $entries), 409, 'Statement does not match ledger claims.');
                $orders = $entries->pluck('seller_order_id')->unique()->values()->all();
                $this->lockOrders($seller, $orders);
                $current = $this->eligible($seller, $orders, $id);
                abort_unless($current->isNotEmpty() && $current->sum('net') === $batch->net_minor && $current->pluck('entries')->collapse()->sort()->values()->all() === $entries->pluck('ledger_id')->all(), 409, 'Settlement changed after preview.');
            } else {
                $links->update(['claimed_ledger_id' => null]);
            }
            DB::table('seller_settlements')->where('id', $id)->update(['status' => $decision, 'reason' => $reason, 'reviewed_by' => $actor->id, 'updated_at' => now()]);
        }, 3);
    }

    private function lockSeller(User $actor, int $seller, bool $requireApproved = true): void
    {
        $account = SellerAccount::lockForUpdate()->findOrFail($seller);
        abort_if($requireApproved && $account->status !== 'approved', 409);
        // Avoid opening a repeatable-read snapshot before locking the selected orders.
        abort_if($account->users()->whereKey($actor->id)->lockForUpdate()->first() !== null, 403);
    }

    private function lockOrders(int $seller, array $orders): void
    {
        $locked = SellerOrder::where('seller_account_id', $seller)->whereKey($orders)->orderBy('id')->lockForUpdate()->get(['id']);
        abort_unless($locked->count() === count($orders), 404);
    }
}
