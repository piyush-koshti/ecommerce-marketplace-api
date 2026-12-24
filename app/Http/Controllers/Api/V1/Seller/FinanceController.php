<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\SellerAccount;
use App\Services\MarketplaceExport;
use App\Services\OrderNotices;
use App\Services\Payments\PayoutInstructions;
use App\Services\SellerFinance;
use App\Services\SellerStatement;
use App\Services\SettlementReview;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public function __construct(private SellerFinance $finance) {}

    private function owner(Request $request, SellerAccount $seller): void
    {
        abort_unless($request->user()->hasVerifiedEmail() && $seller->status === 'approved' &&
            $seller->users()->whereKey($request->user()->id)->wherePivot('status', 'active')->wherePivot('membership_role', 'owner')->exists(), 404);
    }

    public function rule(Request $request): JsonResponse
    {
        $data = $request->validate(['seller_account_id' => ['nullable', 'integer', 'exists:seller_accounts,id'], 'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'rate_bps' => ['required', 'integer', 'between:0,10000'], 'hold_days' => ['required', 'integer', 'between:0,3650']]);
        $data += $request->validate(['priority' => 'sometimes|integer|min:0|max:100000', 'effective_from' => 'nullable|date_format:Y-m-d\TH:i', 'effective_until' => ['nullable', 'date_format:Y-m-d\TH:i', Rule::when($request->filled('effective_from'), 'after:effective_from')]]);
        foreach (['effective_from', 'effective_until'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = $request->date($field)->toDateTimeString();
            }
        }
        abort_unless(! empty($data['seller_account_id']) || ! empty($data['category_id']) || ($request->routeIs('admin.finance.rule') && $request->boolean('marketplace')), 422, 'Choose an explicit commission scope.');
        if (! empty($data['seller_account_id'])) {
            abort_if($request->user()->sellerAccounts()->whereKey($data['seller_account_id'])->exists(), 403);
        }
        $id = DB::table('commission_rules')->insertGetId($data + ['actor_id' => $request->user()->id, 'created_at' => now()]);

        return ApiResponse::success(['id' => $id], 201);
    }

    public function index(Request $request, SellerAccount $sellerAccount): JsonResponse|StreamedResponse
    {
        $this->owner($request, $sellerAccount);
        $seller = $sellerAccount->id;
        $input = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')], 'format' => 'nullable|in:csv,xlsx']);
        $statement = app(SellerStatement::class)->query($seller, $input['from'] ?? '1970-01-01', Carbon::parse($input['to'] ?? today())->addDay()->toDateString());
        if (isset($input['format'])) {
            return app(MarketplaceExport::class)->download($statement, SellerStatement::COLUMNS, 'seller-statement', $input['format']);
        }
        $ledger = DB::table('seller_ledger as l')->join('seller_orders as s', 's.id', '=', 'l.seller_order_id')->where('l.seller_account_id', $seller)->latest('l.id');
        if (! empty($input['from'])) {
            $ledger->where('l.created_at', '>=', $input['from']);
        }
        if (! empty($input['to'])) {
            $ledger->where('l.created_at', '<', Carbon::parse($input['to'])->addDay());
        }
        $payouts = DB::table('seller_payouts')->where('seller_account_id', $seller)->latest('id')->limit(30)->get();
        $history = DB::table('payout_events')->whereIn('seller_payout_id', $payouts->pluck('id'))->orderBy('id')->get(['seller_payout_id', 'status', 'reason', 'created_at'])->groupBy('seller_payout_id');
        foreach ($payouts as $payout) {
            $payout->events = $history->get($payout->id, []);
        }

        $issues = [];
        $balance = $this->finance->balance($seller, $issues);

        return ApiResponse::success(['statement' => $statement->first(), 'balance' => $balance, 'issues' => $issues, 'ledger' => $ledger->paginate(25, ['l.*', 's.seller_order_number']),
            'statements' => DB::table('seller_settlements')->where('seller_account_id', $seller)->where('status', 'approved')->latest('id')->limit(50)->get(['id', 'net_minor']), 'payouts' => $payouts])->header('Cache-Control', 'private, no-store');
    }

    public function requestPayout(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        $this->owner($request, $sellerAccount);
        $data = $request->validate(['amount_minor' => ['required', 'integer', 'min:1'], 'request_key' => ['required', 'uuid'], 'seller_settlement_id' => 'nullable|integer|min:1']);
        $data['request_key'] = strtolower($data['request_key']);
        $id = DB::transaction(function () use ($request, $sellerAccount, $data): int {
            $seller = SellerAccount::lockForUpdate()->findOrFail($sellerAccount->id);
            $this->owner($request, $seller);
            abort_if(DB::table('seller_payouts')->where('request_key', $data['request_key'])->exists(), 409, 'Duplicate payout request.');
            $profile = DB::table('seller_profiles')->where('seller_account_id', $seller->id)->where('status', 'approved')->latest('id')->first();
            abort_unless($profile, 409, 'Approved payment details required.');
            $balance = $this->finance->balance($seller->id);
            abort_if($balance['exceptions'] || $balance['available'] < $data['amount_minor'], 409, 'Reconciliation required or insufficient available balance.');
            app(SettlementReview::class)->verifyPayout($seller->id, $data['seller_settlement_id'] ?? null, $data['amount_minor']);
            $id = DB::table('seller_payouts')->insertGetId($data + ['seller_account_id' => $seller->id, 'seller_profile_id' => $profile->id, 'requested_by' => $request->user()->id, 'status' => 'requested', 'created_at' => now(), 'updated_at' => now()]);
            $this->event($id, $request->user()->id, 'requested', 'Owner requested payout.');

            return $id;
        }, 3);

        return ApiResponse::success(['id' => $id], 201);
    }

    private function event(int $id, int $actor, string $status, string $reason): void
    {
        DB::table('payout_events')->insert(['seller_payout_id' => $id, 'actor_id' => $actor, 'status' => $status, 'reason' => $reason, 'created_at' => now()]);
    }

    public function instructions(Request $request, int $payout, PayoutInstructions $instructions): JsonResponse
    {
        return ApiResponse::success($instructions->prepare($payout, $request->user()->id))->header('Cache-Control', 'private, no-store');
    }

    public function pending(): JsonResponse
    {
        return ApiResponse::success(['approved' => DB::table('seller_payouts')->where('status', 'approved')->latest('id')->limit(25)->get(['id', 'seller_account_id', 'amount_minor']), 'rules' => DB::table('commission_rules')->latest('id')->limit(25)->get(),
            'requests' => DB::table('seller_payouts')->where('status', 'requested')->orderBy('id')->paginate(20)]);
    }

    public function decide(Request $request, int $payout): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected'], 'reason' => ['required', 'string', 'max:500']]);
        $row = DB::table('seller_payouts')->where('id', $payout)->firstOrFail();
        DB::transaction(function () use ($request, $payout, $data, $row): void {
            $seller = SellerAccount::lockForUpdate()->findOrFail($row->seller_account_id);
            $row = DB::table('seller_payouts')->lockForUpdate()->find($payout);
            abort_unless($row->status === 'requested', 409);
            abort_if($seller->users()->whereKey($request->user()->id)->exists() || $row->requested_by === $request->user()->id, 403);
            if ($data['status'] === 'approved') {
                app(SettlementReview::class)->verifyPayout($seller->id, $row->seller_settlement_id);
                $balance = $this->finance->balance($seller->id);
                $profile = DB::table('seller_profiles')->where('seller_account_id', $seller->id)->where('status', 'approved')->latest('id')->value('id');
                abort_unless($seller->status === 'approved' && $profile === $row->seller_profile_id && ! $balance['exceptions'] && $balance['available'] >= 0, 409, 'Reconciliation or profile review required.');
            }
            DB::table('seller_payouts')->where('id', $payout)->update(['status' => $data['status'], 'updated_at' => now()]);
            $this->event($payout, $request->user()->id, $data['status'], $data['reason']);
            app(OrderNotices::class)->queue($row->requested_by, 'payout-'.$payout, 'payout', [':status' => $data['status']], true);
        }, 3);

        return ApiResponse::success($data);
    }
}
