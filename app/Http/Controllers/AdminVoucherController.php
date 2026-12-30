<?php

namespace App\Http\Controllers;

use App\Jobs\DeliverOrderNotice;
use App\Services\GiftVouchers;
use App\Services\MarketplaceExport;
use App\Services\VoucherLedger;
use App\Support\AdminPagination;
use App\Support\IsolatedSimulation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminVoucherController extends Controller
{
    public function create(): View
    {
        return view('admin.voucher-form');
    }

    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'until' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')], 'format' => 'nullable|in:csv,xlsx', 'state' => 'nullable|in:enabled,disabled', 'voucher' => 'nullable|integer|min:1']);
        $query = DB::table('gift_vouchers')->select(['id', 'suffix', 'value_minor', 'currency', 'issue_on', 'expires_on', 'revision', 'enabled', 'synthetic']);
        if (isset($filters['state'])) {
            $query->where('enabled', $filters['state'] === 'enabled');
        }
        if (isset($filters['voucher'])) {
            $query->where('id', $filters['voucher']);
        }
        if (isset($filters['from'])) {
            $query->where('issue_on', '>=', $filters['from']);
        }
        if (isset($filters['until'])) {
            $query->where('issue_on', '<=', $filters['until']);
        }
        if (isset($filters['format'])) {
            abort_unless($request->user()->hasAdminPermission('reports.view'), 403);
            $columns = ['id', 'issue_on', 'expires_on', 'enabled', 'synthetic', 'currency', 'value_minor', 'redeemed_minor'];
            $export = (clone $query)->select(array_slice($columns, 0, -1))->selectSub(DB::table('gift_voucher_redemptions')->whereColumn('voucher_id', 'gift_vouchers.id')->selectRaw('COALESCE(SUM(amount_minor),0)'), 'redeemed_minor');
            DB::table('marketplace_audits')->insert(['action' => 'admin.voucher.export', 'actor_id' => $request->user()->id, 'method' => 'GET', 'entities' => json_encode($filters, JSON_THROW_ON_ERROR), 'response_status' => 200, 'created_at' => now()]);

            return app(MarketplaceExport::class)->download($export, $columns, 'voucher-drafts', $filters['format']);
        }
        $totals = (clone $query)->select(['currency', 'synthetic'])->selectRaw('COUNT(*) as drafts,SUM(value_minor) as face_total')->groupBy('currency', 'synthetic')->get();
        $vouchers = $query->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString();
        $spent = DB::table('gift_voucher_redemptions')->whereIn('voucher_id', $vouchers->pluck('id'))->groupBy('voucher_id')->selectRaw('voucher_id,sum(amount_minor) as spent')->pluck('spent', 'voucher_id');
        $history = isset($filters['voucher']) && $vouchers->isNotEmpty() ? DB::table('gift_voucher_redemptions')->where('voucher_id', $filters['voucher'])->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['created_at', 'amount_minor', 'remaining_minor'], 'journal')->withQueryString() : null;

        $template = DB::table('notice_templates')->where('topic', 'gift_voucher')->where('channel', 'email')->whereNotNull('subject')->whereNotNull('template_name')->latest('id')->value('id');
        $previews = DB::table('notice_deliveries')->where('channel', GiftVouchers::PREVIEW)->whereIn('event_key', $vouchers->pluck('id')->map(fn ($id) => (string) $id))->pluck('status', 'event_key');

        $simulation = IsolatedSimulation::available();
        $entries = collect();
        $summary = null;
        $funding = collect();
        if ($simulation) {
            IsolatedSimulation::ensure();
            $summary = app(VoucherLedger::class)->reconcile();
            $entries = DB::table('voucher_ledger_entries')->whereIn('voucher_id', $vouchers->pluck('id'))->orderBy('id')->get()->groupBy('voucher_id');
            foreach ($entries as $id => $rows) {
                if ($spent->has($id)) {
                    $spent->put($id, $spent->get($id) - $rows->where('kind', 'restored')->sum('delta_minor'));
                }
            }
            $funding = DB::table('voucher_funding_references')->where('synthetic', true)->whereIn('voucher_id', $vouchers->pluck('id'))
                ->get(['voucher_id', 'amount_minor', 'liability_owner', 'claimed_at', 'cancelled_at'])->keyBy('voucher_id');
        }

        return view('admin.vouchers', compact('entries', 'summary', 'simulation', 'funding', 'template', 'previews', 'totals', 'vouchers', 'spent', 'history'));
    }

    public function restore(Request $request, int $entry, VoucherLedger $ledger): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'scope' => 'required|in:full,partial']);
        $result = $ledger->restore($request->user(), $entry, $data['scope']);

        return back()->with('status', $result === 'review' ? 'Finance review required. No balance changed.' : 'Voucher component restored in simulation.');
    }

    public function decide(Request $request, int $voucher, string $decision, GiftVouchers $service): RedirectResponse
    {
        IsolatedSimulation::ensure();
        $data = $request->validate(['current_password' => 'required|current_password:web', 'reference' => $decision === 'approve' ? 'required|uuid' : 'prohibited']);
        if ($decision === 'recover') {
            $request->validate(['revision' => 'required|integer|min:1']);
            $service->recoverSynthetic($request->user(), $voucher, $request->integer('revision'));

            return back()->with('status', 'Previous code invalidated. Recipient can reveal a new test code.');
        }
        if ($decision === 'approve') {
            $service->approveSynthetic($request->user(), $voucher, $data['reference']);
        } else {
            $service->cancelSynthetic($request->user(), $voucher);
        }

        return back()->with('status', $decision === 'approve' ? 'Synthetic voucher approved.' : 'Unused synthetic voucher cancelled.');
    }

    public function preview(Request $request, int $voucher, GiftVouchers $service): RedirectResponse
    {
        $fields = $request->validate(['current_password' => 'required|current_password:web', 'revision' => 'required|integer|min:1', 'template_id' => 'required|integer|min:1']);
        DB::transaction(function () use ($fields, $request, $voucher, $service): void {
            abort_unless($service->eligibleForPreview($voucher, (int) $fields['revision']), 409);
            $version = DB::table('notice_templates')->where('topic', 'gift_voucher')->where('channel', 'email')->whereNotNull('subject')->whereNotNull('template_name')->where('id', $fields['template_id'])->lockForUpdate()->firstOrFail();
            $key = ['channel' => $service::PREVIEW, 'event_key' => (string) $voucher];
            $prior = DB::table('notice_deliveries')->where($key)->lockForUpdate()->first();
            $snapshot = ['revision' => $version->id, 'voucher_revision' => (int) $fields['revision']];
            if ($prior) {
                abort_unless($prior->user_id === $request->user()->id && json_decode($prior->email_snapshot, true) == $snapshot, 409);

                return;
            }
            $id = DB::table('notice_deliveries')->insertGetId($key + ['user_id' => $request->user()->id, 'message' => 'Synthetic voucher preview', 'email_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'mandatory' => false, 'marketing' => false, 'status' => 'queued', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => 'admin.voucher.preview', 'method' => 'POST', 'entities' => json_encode(['voucher_id' => $voucher, 'template_id' => $version->id, 'delivery_id' => $id], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
            DeliverOrderNotice::dispatch($id)->afterCommit();
        });

        return back()->with('status', 'Synthetic preview recorded. No voucher issued.');
    }

    public function save(Request $request, ?int $voucher = null): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $voucher): void {
            if ($voucher) {
                $data = $request->validate(['revision' => 'required|integer|min:1', 'enabled' => 'required|boolean']);
                $row = DB::table('gift_vouchers')->where('id', $voucher)->lockForUpdate()->firstOrFail();
                abort_if(DB::table('voucher_funding_references')->where('voucher_id', $voucher)->exists(), 409);
                abort_unless($row->revision === (int) $data['revision'] && (bool) $row->enabled !== (bool) $data['enabled'], 409);
                abort_if($data['enabled'] && $row->expires_on && $row->expires_on < today()->toDateString(), 409);
                DB::table('gift_vouchers')->where('id', $voucher)->update(['revision' => $row->revision + 1, 'enabled' => $data['enabled'], 'updated_at' => now()]);
                $action = $data['enabled'] ? 'enable' : 'disable';
            } else {
                $data = $request->validate(['request_key' => 'required|uuid', 'recipient' => 'required|email:rfc|max:254', 'value_minor' => 'required|integer|min:1|max:999999999999', 'currency' => 'required|in:INR', 'issue_on' => 'required|date_format:Y-m-d', 'expires_on' => 'nullable|date_format:Y-m-d|after_or_equal:issue_on']);
                DB::table('roles')->where('name', 'finance_admin')->lockForUpdate()->firstOrFail();
                $prior = DB::table('gift_vouchers')->where('request_key', $data['request_key'])->first();
                if ($prior) {
                    abort_unless($prior->actor_id === $request->user()->id && $prior->value_minor === (int) $data['value_minor'] && $prior->issue_on === $data['issue_on'] && $prior->expires_on === ($data['expires_on'] ?? null) && Crypt::decryptString($prior->recipient) === $data['recipient'], 409);

                    return;
                }
                $code = bin2hex(random_bytes(24));
                $data['recipient'] = Crypt::encryptString($data['recipient']);
                $voucher = DB::table('gift_vouchers')->insertGetId($data + ['code_hash' => hash('sha256', $code), 'suffix' => substr($code, -4), 'actor_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
                $action = 'draft';
            }
            DB::table('marketplace_audits')->insert(['action' => 'admin.voucher.'.$action, 'actor_id' => $request->user()->id, 'method' => 'POST', 'entities' => json_encode(['voucher_id' => $voucher], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
        });

        return to_route('admin.vouchers')->with('status', 'Voucher draft saved. Redemption remains disabled.');
    }
}
