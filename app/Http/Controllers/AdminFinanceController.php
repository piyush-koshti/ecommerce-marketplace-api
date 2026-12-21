<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\Seller\FinanceController;
use App\Models\Order;
use App\Models\SellerAccount;
use App\Models\SellerOrder;
use App\Services\Checkout\HistoricalPricing;
use App\Services\CreditNoteReview;
use App\Services\InvoiceTaxReport;
use App\Services\MarketplaceExport;
use App\Services\SellerFinance;
use App\Services\SettlementReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AdminFinanceController extends Controller
{
    public const REPORTS = [
        'invoice-gst' => ['seller_orders', ['id', 'seller_order_number', 'order_id', 'seller_account_id', 'status', 'created_at']],
        'seller-gst' => ['seller_orders', ['id', 'seller_order_number', 'order_id', 'seller_account_id', 'status', 'created_at']],
        'gst-review' => ['orders', ['id', 'order_number', 'status', 'payment_status', 'currency', 'tax_total', 'created_at']],
        'commissions' => ['commission_rules', ['id', 'seller_account_id', 'category_id', 'priority', 'rate_bps', 'hold_days', 'effective_from', 'effective_until', 'actor_id', 'created_at']],
        'issued-invoices' => ['invoice_versions', ['id', 'number', 'version', 'order_id', 'seller_order_id', 'created_at']],
        'credit-notes' => ['invoice_versions', ['id', 'number', 'version', 'order_id', 'seller_order_id', 'created_at']],
        'order-summaries' => ['invoice_versions', ['id', 'number', 'version', 'order_id', 'created_at']],
        'ledger' => ['seller_ledger', ['id', 'seller_account_id', 'seller_order_id', 'event_key', 'amount_minor', 'commission_minor', 'hold_days', 'created_at']],
        'settlements' => ['seller_settlements', ['id', 'seller_account_id', 'net_minor', 'status', 'created_by', 'reviewed_by', 'reason', 'created_at', 'updated_at']],
        'payouts' => ['seller_payouts', ['id', 'seller_account_id', 'amount_minor', 'status', 'request_key', 'created_at']],
        'payments' => ['payment_intents', ['id', 'order_id', 'provider', 'provider_payment_id', 'amount_minor', 'currency', 'status', 'failure_code', 'reconciled_at', 'created_at']],
        'discrepancies' => ['payment_intents', ['id', 'order_id', 'provider', 'provider_payment_id', 'amount_minor', 'currency', 'status', 'captured_at', 'created_at']],
        'transactions' => ['payment_transactions', ['id', 'payment_intent_id', 'provider_transaction_id', 'transaction_type', 'status', 'amount', 'created_at']],
        'collections' => ['cod_collections', ['id', 'seller_order_id', 'amount_minor', 'reference', 'created_at']],
        'webhooks' => ['payment_webhook_events', ['id', 'provider', 'event_id', 'event_type', 'processing_status', 'processed_at', 'created_at']],
        'adjustments' => ['order_adjustments', ['id', 'seller_order_id', 'kind', 'status', 'amount_minor', 'shipping_minor', 'created_at']],
    ];

    public function report(Request $request, string $section): View|StreamedResponse
    {
        [$table,$columns] = self::REPORTS[$section];
        if ($section === 'payouts') {
            abort_unless($request->user()->hasAdminPermission('payouts.view'), 403);
        }
        $data = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'until' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')], 'number' => 'nullable|string|max:16', 'event_key' => 'nullable|string|max:100', 'provider_payment_id' => 'nullable|string|max:255', 'provider_transaction_id' => 'nullable|string|max:255', 'provider' => 'nullable|string|max:255', 'transaction_type' => 'nullable|string|max:255', 'kind' => 'nullable|string|max:255', 'request_key' => 'nullable|string|max:255',  'format' => 'nullable|in:csv,xlsx', 'seller_account_id' => 'nullable|integer|min:1', 'seller_order_id' => 'nullable|integer|min:1', 'order_id' => 'nullable|integer|min:1', 'status' => 'nullable|string|max:40', 'processing_status' => 'nullable|string|max:40', 'category_id' => 'nullable|integer|min:1', 'payment_intent_id' => 'nullable|integer|min:1']);
        $query = match ($section) {
            'gst-review' => Order::with('sellerOrders.items')->select([...$columns, 'subtotal', 'discount_total', 'shipping_total', 'grand_total', 'pricing_snapshot']),
            'seller-gst' => SellerOrder::with('order.sellerOrders.items')->select($columns),
            default => DB::table($table)->select($columns),
        };
        if ($table === 'invoice_versions') {
            $prefix = match ($section) {
                'issued-invoices' => 'invoice-',
                'credit-notes' => 'credit-',
                'order-summaries' => 'summary-',
            };
            $query->where('document_key', 'like', $prefix.'%');
        }
        if (in_array($section, ['payments', 'discrepancies'], true)) {
            $check = "CASE WHEN captured_at IS NULL THEN 'Not captured'
                WHEN NOT EXISTS (SELECT 1 FROM orders o WHERE o.id=payment_intents.order_id AND o.currency=payment_intents.currency AND ROUND(o.grand_total * 100)=payment_intents.amount_minor) THEN 'Order mismatch'
                WHEN (SELECT COUNT(*) FROM payment_intents p WHERE p.order_id=payment_intents.order_id AND p.captured_at IS NOT NULL) <> 1 THEN 'Multiple captures'
                WHEN (SELECT COUNT(*) FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='payment' AND t.status='captured') <> 1 THEN 'Capture count mismatch'
                WHEN NOT EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='payment' AND t.status='captured' AND t.provider_transaction_id=payment_intents.provider_payment_id AND ROUND(t.amount * 100)=payment_intents.amount_minor) THEN 'Capture mismatch'
                WHEN EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='refund' AND t.status='processed' AND NOT EXISTS (SELECT 1 FROM order_adjustments a WHERE a.payment_intent_id=t.payment_intent_id AND a.refund_reference=t.provider_transaction_id AND a.status='refunded' AND a.amount_minor=ROUND(t.amount * 100))) THEN 'Unmatched refund'
                WHEN EXISTS (SELECT 1 FROM order_adjustments a WHERE a.payment_intent_id=payment_intents.id AND a.status='refunded' AND NOT EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=a.payment_intent_id AND t.transaction_type='refund' AND t.status='processed' AND a.refund_reference=t.provider_transaction_id AND a.amount_minor=ROUND(t.amount * 100))) THEN 'Missing refund transaction'
                ELSE 'Matched' END";
            $query->selectRaw($check.' as reconciliation');
            $columns[] = 'reconciliation';
            if ($section === 'discrepancies') {
                $query->whereNotNull('captured_at')->whereRaw("($check) <> 'Matched'");
            }
        }
        $filters = array_intersect($columns, ['number', 'provider_payment_id', 'provider_transaction_id', 'provider', 'transaction_type', 'kind', 'request_key', 'event_key', 'seller_account_id', 'seller_order_id', 'order_id', 'category_id', 'status', 'processing_status', 'payment_intent_id']);
        foreach ($filters as $field) {
            if (isset($data[$field])) {
                $query->where($field, $data[$field]);
            }
        }
        if (in_array($section, ['issued-invoices', 'credit-notes'], true)) {
            $seller = 'SELECT so.seller_account_id FROM seller_orders so WHERE so.id = invoice_versions.seller_order_id AND so.order_id = invoice_versions.order_id';
            $query->selectRaw("($seller) as seller_account_id");
            $columns[] = 'seller_account_id';
            $filters[] = 'seller_account_id';
            if (isset($data['seller_account_id'])) {
                $query->whereRaw("($seller) = ?", [$data['seller_account_id']]);
            }
        }
        if (isset($data['from'])) {
            $query->where('created_at', '>=', $request->date('from'));
        }
        if (isset($data['until'])) {
            $query->where('created_at', '<', $request->date('until')->addDay());
        }
        if ($section === 'commissions') {
            $query->selectRaw('COALESCE((SELECT active FROM commission_rule_events WHERE commission_rule_id = commission_rules.id ORDER BY id DESC LIMIT 1), 1) as enabled');
            $columns[] = 'enabled';
        }
        if ($section === 'ledger') {
            $query->selectRaw('amount_minor - commission_minor as net_minor');
            $columns[] = 'net_minor';
        }
        $project = null;
        if ($section === 'invoice-gst') {
            $query->selectRaw('(SELECT o.order_number FROM orders o WHERE o.id = seller_orders.order_id) AS order_number');
            $columns = [...$columns, 'order_number', 'review', ...InvoiceTaxReport::columns()];
            $project = app(InvoiceTaxReport::class);
        }
        if ($section === 'credit-notes') {
            $query->addSelect(['document_key', 'snapshot'])
                ->selectRaw('(SELECT o.order_number FROM orders o WHERE o.id = invoice_versions.order_id) as order_reference')
                ->selectRaw('(SELECT so.seller_order_number FROM seller_orders so WHERE so.id = invoice_versions.seller_order_id) as group_reference')
                ->selectRaw("(SELECT a.amount_minor FROM order_adjustments a WHERE a.seller_order_id = invoice_versions.seller_order_id AND a.id = CAST(SUBSTR(invoice_versions.document_key, 8) AS SIGNED) AND a.status IN ('adjusted','refunded')) as adjusted_minor");
            array_push($columns, 'credit_minor', 'cgst_minor', 'sgst_minor', 'utgst_minor', 'igst_minor', 'review');
            $project = app(CreditNoteReview::class)->project(...);
        }
        if (in_array($section, ['gst-review', 'seller-gst'], true)) {
            if ($section === 'seller-gst') {
                array_push($columns, 'currency', 'tax_total');
            }
            $pricing = app(HistoricalPricing::class);
            $project = fn (Order|SellerOrder $record): object => $this->gstRow($record, $pricing);
            array_push($columns, 'cgst', 'sgst', 'utgst', 'igst', 'review');
        }
        $export = isset($data['format']);
        $this->audit($request, 'admin.finance.'.$section.($export ? '.export' : '.view'), [], 200);
        if ($export) {
            return app(MarketplaceExport::class)->download($query, $columns, 'marketplace-'.$section, $data['format'], $project);
        }
        if ($section === 'ledger') {
            $query->addSelect('lines');
        }
        $records = $query->latest('id')->paginate(20)->withQueryString();
        if ($project !== null) {
            if ($project instanceof InvoiceTaxReport) {
                $project->prepare($records->getCollection());
            }
            $records->through($project);
        }
        $ids = $records->getCollection()->pluck('id');
        $events = collect();
        $accounts = [];
        if ($section === 'commissions') {
            $events = DB::table('commission_rule_events')->whereIn('commission_rule_id', $ids)->latest('id')->get()->groupBy('commission_rule_id');
        }
        if ($section === 'payouts') {
            $events = DB::table('payout_events')->whereIn('seller_payout_id', $ids)->orderBy('id')->get()->groupBy('seller_payout_id');
            $profiles = DB::table('seller_payouts as p')->join('seller_profiles as s', 's.id', '=', 'p.seller_profile_id')->whereColumn('s.seller_account_id', 'p.seller_account_id')->whereIn('p.id', $ids)->get(['p.id', 's.details']);
            foreach ($profiles as $profile) {
                $number = json_decode(Crypt::decryptString($profile->details), true, flags: JSON_THROW_ON_ERROR)['bank_account'] ?? '';
                $accounts[$profile->id] = strlen($number) > 4 ? '****'.substr($number, -4) : 'Unavailable';
            }
        }
        $sections = array_keys(self::REPORTS);
        $canReview = $request->user()->hasAdminPermission('finance.reconcile');

        return view('admin.finance', compact('section', 'columns', 'records', 'filters', 'sections', 'events', 'accounts', 'canReview'));
    }

    private function gstRow(Order|SellerOrder $record, HistoricalPricing $pricing): object
    {
        $seller = $record instanceof SellerOrder;
        $order = $seller ? $record->order : $record;
        $row = $record->only(self::REPORTS[$seller ? 'seller-gst' : 'gst-review'][1]);
        $row['currency'] = $order->currency;
        $parts = array_fill_keys(['cgst', 'sgst', 'utgst', 'igst'], null);
        $review = 'Review historical pricing';
        try {
            if ($seller) {
                $checked = $pricing->sellerTax($order, $record->id);
            } else {
                $pricing->groups($order);
                $checked = array_intersect_key($order->pricing_snapshot['gst'], $parts);
            }
            $review = $pricing->missingInvoiceFields($order) ? 'Review order seller details or HSN' : 'Pricing matched';
            $parts = $checked;
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }
        } catch (\TypeError|\ValueError) {
            $review = 'Review malformed historical pricing';
        }

        return (object) ($row + $parts + ['review' => $review, 'tax_total' => null]);
    }

    public function adjust(Request $request, SellerFinance $finance): RedirectResponse
    {
        $data = $request->validate(['seller_account_id' => 'required|integer|min:1', 'seller_order_id' => 'required|integer|min:1', 'direction' => 'required|in:credit,debit', 'amount_minor' => 'required|integer|min:1|max:999999999999', 'reason' => 'required|string|max:500', 'reference' => 'required|uuid', 'current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $data, $finance): void {
            $seller = SellerAccount::lockForUpdate()->findOrFail($data['seller_account_id']);
            $group = SellerOrder::where('seller_account_id', $seller->id)->lockForUpdate()->findOrFail($data['seller_order_id']);
            abort_if($seller->users()->whereKey($request->user()->id)->exists(), 403);
            abort_unless($group->status === 'delivered' && $seller->status === 'approved', 409);
            $key = 'manual-'.strtolower($data['reference']);
            abort_if(DB::table('seller_ledger')->where('event_key', $key)->exists(), 409, 'Reference already recorded.');
            abort_if(DB::table('settlement_entries as entries')->join('seller_ledger as ledger', 'ledger.id', '=', 'entries.claimed_ledger_id')->join('seller_settlements as batches', 'batches.id', '=', 'entries.seller_settlement_id')->where('ledger.seller_order_id', $group->id)->where('batches.status', 'pending')->exists(), 409, 'Review the pending statement first.');
            abort_if($finance->balance($seller->id)['exceptions'], 409, 'Reconcile the existing balance first.');
            $amount = (int) $data['amount_minor'] * ($data['direction'] === 'debit' ? -1 : 1);
            $id = DB::table('seller_ledger')->insertGetId(['seller_account_id' => $seller->id, 'seller_order_id' => $group->id, 'event_key' => $key, 'amount_minor' => $amount, 'commission_minor' => 0, 'lines' => '[]', 'created_at' => now()]);
            abort_if($finance->balance($seller->id)['exceptions'], 409, 'Adjustment would leave an unreconciled balance.');
            $note = DB::table('admin_notes')->insertGetId(['order_id' => $group->order_id, 'author_id' => $request->user()->id, 'body' => 'Ledger #'.$id.' · '.$data['reason'], 'created_at' => now()]);
            $this->audit($request, 'admin.ledger.'.$data['direction'], ['ledger_id' => $id, 'note_id' => $note, 'seller_order_id' => $group->id]);
        }, 3);

        return back()->with('status', 'Adjustment appended to the ledger.');
    }

    public function rule(Request $request, FinanceController $finance): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web', 'marketplace' => 'nullable|boolean', 'seller_account_id' => 'prohibited_if:marketplace,1', 'category_id' => 'prohibited_if:marketplace,1']);
        DB::transaction(function () use ($finance, $request): void {
            $result = $finance->rule($request)->getData(true);
            $this->audit($request, 'admin.commission.created', ['commission_rule_id' => $result['data']['id']]);
        });

        return back()->with('status', 'Commission terms appended.');
    }

    public function toggle(Request $request, int $rule): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'active' => 'required|boolean', 'reason' => 'required|string|max:500']);
        DB::transaction(function () use ($request, $data, $rule): void {
            $row = DB::table('commission_rules')->where('id', $rule)->lockForUpdate()->firstOrFail();
            abort_if($row->seller_account_id && $request->user()->sellerAccounts()->whereKey($row->seller_account_id)->exists(), 403);
            $active = DB::table('commission_rule_events')->where('commission_rule_id', $rule)->latest('id')->value('active') ?? true;
            abort_if((bool) $active === (bool) $data['active'], 409);
            DB::table('commission_rule_events')->insert(['actor_id' => $request->user()->id, 'commission_rule_id' => $rule, 'active' => $data['active'], 'reason' => $data['reason'], 'created_at' => now()]);
            $this->audit($request, 'admin.commission.'.($data['active'] ? 'enabled' : 'disabled'), ['commission_rule_id' => $rule]);
        });

        return back()->with('status', 'Rule status recorded.');
    }

    public function payout(Request $request, int $payout, FinanceController $finance): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $payout, $finance): void {
            $finance->decide($request, $payout);
            $this->audit($request, 'admin.payout.'.$request->input('status'), ['payout_id' => $payout]);
        });

        return back()->with('status', 'Decision recorded. No bank transfer initiated.');
    }

    public function statement(Request $request, SellerAccount $seller, int $batch, SettlementReview $review, MarketplaceExport $export): StreamedResponse
    {
        $format = $request->validate(['format' => 'required|in:csv,xlsx'])['format'];
        $statement = DB::table('seller_settlements')->where('seller_account_id', $seller->id)->where('id', $batch)->firstOrFail();
        abort_unless($statement->status === 'approved', 409);
        $links = DB::table('settlement_entries as e')->where('e.seller_settlement_id', $batch);
        $count = (clone $links)->count();
        $query = $links->join('seller_ledger as l', 'l.id', '=', 'e.ledger_id')->where('l.seller_account_id', $seller->id)
            ->select(['l.id', 'e.seller_settlement_id', 'e.ledger_id', 'e.claimed_ledger_id', 'l.seller_account_id', 'l.seller_order_id', 'l.event_key', 'l.amount_minor', 'l.commission_minor', 'l.created_at'])
            ->selectRaw('l.amount_minor - l.commission_minor as net_minor');
        $entries = (clone $query)->lazyById(500, 'l.id', 'id');
        abort_unless($review->statementMatches($statement, $entries, $count), 409);
        $this->audit($request, 'admin.settlements.export', ['seller_account_id' => $seller->id, 'seller_settlement_id' => $batch], 200);
        $columns = ['seller_settlement_id', 'seller_account_id', 'seller_order_id', 'ledger_id', 'event_key', 'amount_minor', 'commission_minor', 'net_minor', 'created_at'];

        return $export->download(DB::query()->fromSub($query, 'statement_lines'), $columns, 'seller-'.$seller->id.'-settlement-'.$batch.'-INR', $format);
    }

    public function settlements(Request $request, SellerAccount $seller, SettlementReview $review): View
    {
        $orders = DB::table('seller_orders')->where('seller_account_id', $seller->id)->where('status', 'delivered')->latest('id')->paginate(30, ['id'], 'orders')->withQueryString();
        $lines = $review->eligible($seller->id, $orders->getCollection()->pluck('id')->all(), null, false);
        $batches = DB::table('seller_settlements')->where('seller_account_id', $seller->id)->latest('id')->paginate(10, ['*'], 'batches')->withQueryString();
        $entries = DB::table('settlement_entries as e')->join('seller_ledger as l', 'l.id', '=', 'e.ledger_id')->where('l.seller_account_id', $seller->id)->whereIn('e.seller_settlement_id', $batches->getCollection()->pluck('id'))->get(['e.seller_settlement_id', 'e.ledger_id', 'e.claimed_ledger_id', 'l.seller_account_id', 'l.id', 'l.seller_order_id', 'l.amount_minor', 'l.commission_minor'])->groupBy('seller_settlement_id');
        $counts = DB::table('settlement_entries')->whereIn('seller_settlement_id', $batches->getCollection()->pluck('id'))
            ->selectRaw('seller_settlement_id, count(*) as total')->groupBy('seller_settlement_id')->pluck('total', 'seller_settlement_id');
        $matches = $batches->getCollection()->mapWithKeys(fn (object $batch): array => [
            $batch->id => $counts->get($batch->id) === $entries->get($batch->id, collect())->count()
                && $review->statementMatches($batch, $entries->get($batch->id, collect())),
        ]);
        $this->audit($request, 'admin.settlements.view', ['seller_account_id' => $seller->id], 200);

        return view('admin.settlements', compact('seller', 'orders', 'lines', 'batches', 'entries', 'matches'));
    }

    public function prepare(Request $request, int $seller, SettlementReview $review): RedirectResponse
    {
        $data = $request->validate(['orders' => 'required|array|min:1|max:30', 'orders.*' => 'required|integer|min:1|distinct']);
        DB::transaction(function () use ($request, $review, $data, $seller): void {
            $id = $review->prepare($request->user(), $seller, array_map('intval', $data['orders']));
            $this->audit($request, 'admin.settlement.pending', ['settlement_id' => $id]);
        }, 3);

        return redirect()->route('admin.settlements', $seller)->with('status', 'Statement prepared for review.');
    }

    public function decide(Request $request, int $seller, int $batch, SettlementReview $review): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'status' => 'required|in:approved,rejected', 'reason' => 'required|string|max:500']);
        DB::transaction(function () use ($request, $review, $data, $seller, $batch): void {
            $review->decide($request->user(), $seller, $batch, $data['status'], $data['reason']);
            $this->audit($request, 'admin.settlement.'.$data['status'], ['settlement_id' => $batch]);
        }, 3);

        return back()->with('status', 'Settlement review recorded.');
    }

    private function audit(Request $request, string $action, array $references, int $status = 302): void
    {
        DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => $action, 'method' => $request->method(), 'entities' => json_encode($references, JSON_THROW_ON_ERROR), 'response_status' => $status, 'created_at' => now()]);
    }
}
