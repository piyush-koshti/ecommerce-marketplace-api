<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\V1\Seller\FinanceController;
use App\Models\Order;
use App\Models\SellerAccount;
use App\Models\SellerOrder;
use App\Services\Checkout\HistoricalPricing;
use App\Services\CreditNoteReview;
use App\Services\FinancialTotals;
use App\Services\InvoiceTaxReport;
use App\Services\MarketplaceExport;
use App\Services\ReportFilters;
use App\Services\SellerFinance;
use App\Services\SellerStatement;
use App\Services\SettlementReview;
use App\Services\StorefrontContent;
use App\Support\AdminPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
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
        'earned-commissions' => ['seller_ledger', ['id', 'seller_account_id', 'seller_order_id', 'event_key', 'amount_minor', 'commission_minor', 'created_at']],
        'ledger' => ['seller_ledger', ['id', 'seller_account_id', 'seller_order_id', 'event_key', 'amount_minor', 'commission_minor', 'hold_days', 'created_at']],
        'settlements' => ['seller_settlements', ['id', 'seller_account_id', 'net_minor', 'status', 'created_by', 'reviewed_by', 'reason', 'created_at', 'updated_at']],
        'payouts' => ['seller_payouts', ['id', 'seller_account_id', 'amount_minor', 'status', 'seller_settlement_id', 'request_key', 'created_at']],
        'payments' => ['payment_intents', ['id', 'order_id', 'provider', 'provider_payment_id', 'amount_minor', 'currency', 'status', 'failure_code', 'reconciled_at', 'created_at']],
        'discrepancies' => ['payment_intents', ['id', 'order_id', 'provider', 'provider_payment_id', 'amount_minor', 'currency', 'status', 'captured_at', 'created_at']],
        'transactions' => ['payment_transactions', ['id', 'payment_intent_id', 'provider_transaction_id', 'transaction_type', 'status', 'amount', 'created_at']],
        'collections' => ['cod_collections', ['id', 'seller_order_id', 'amount_minor', 'reference', 'created_at']],
        'webhooks' => ['payment_webhook_events', ['id', 'provider', 'event_id', 'event_type', 'processing_status', 'processed_at', 'created_at']],
        'adjustments' => ['order_adjustments', ['id', 'seller_order_id', 'payment_intent_id', 'refund_reference', 'kind', 'status', 'amount_minor', 'shipping_minor', 'created_at']],
    ];

    private const REFUNDS = "SELECT COALESCE(SUM(ROUND(t.amount*100)),0) FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='refund' AND t.status='processed'";

    private function finding(): string
    {
        $refunds = self::REFUNDS;

        return "CASE WHEN captured_at IS NULL AND (status IN ('captured','refunded','partially_refunded') OR EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.status IN ('captured','processed'))) THEN 'Unexpected transaction'
                WHEN captured_at IS NULL AND status='failed' THEN 'Failed payment'
                WHEN captured_at IS NULL THEN 'Not captured'
                WHEN NOT EXISTS (SELECT 1 FROM orders o WHERE o.id=payment_intents.order_id AND o.currency=payment_intents.currency AND ROUND(o.grand_total * 100)=payment_intents.amount_minor) THEN 'Order mismatch'
                WHEN (SELECT COUNT(*) FROM payment_intents p WHERE p.order_id=payment_intents.order_id AND p.captured_at IS NOT NULL) <> 1 THEN 'Multiple captures'
                WHEN (SELECT COUNT(*) FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='payment' AND t.status='captured') <> 1 THEN 'Capture count mismatch'
                WHEN NOT EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='payment' AND t.status='captured' AND t.provider_transaction_id=payment_intents.provider_payment_id AND ROUND(t.amount * 100)=payment_intents.amount_minor) THEN 'Capture mismatch'
                WHEN EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='refund' AND t.status='processed' AND NOT EXISTS (SELECT 1 FROM order_adjustments a WHERE a.payment_intent_id=t.payment_intent_id AND a.refund_reference=t.provider_transaction_id AND a.status='refunded' AND a.amount_minor=ROUND(t.amount * 100))) THEN 'Unmatched refund'
                WHEN EXISTS (SELECT 1 FROM order_adjustments a WHERE a.payment_intent_id=payment_intents.id AND a.status='refunded' AND NOT EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=a.payment_intent_id AND t.transaction_type='refund' AND t.status='processed' AND a.refund_reference=t.provider_transaction_id AND a.amount_minor=ROUND(t.amount * 100))) THEN 'Missing refund transaction'
                WHEN EXISTS (SELECT 1 FROM order_adjustments a JOIN seller_orders so ON so.id=a.seller_order_id WHERE a.payment_intent_id=payment_intents.id AND so.order_id<>payment_intents.order_id) THEN 'Refund order mismatch'
                WHEN ($refunds)>amount_minor THEN 'Excess refund'
                WHEN status<>CASE WHEN ($refunds)=amount_minor THEN 'refunded' WHEN ($refunds)>0 THEN 'partially_refunded' ELSE 'captured' END OR NOT EXISTS (SELECT 1 FROM orders o WHERE o.id=payment_intents.order_id AND o.payment_status=CASE WHEN ($refunds)=payment_intents.amount_minor THEN 'refunded' WHEN ($refunds)>0 THEN 'partially_refunded' ELSE 'paid' END) THEN 'Payment state mismatch'
                WHEN EXISTS (SELECT 1 FROM payment_transactions t WHERE t.payment_intent_id=payment_intents.id AND t.transaction_type='refund' AND t.status='failed' AND NOT EXISTS (SELECT 1 FROM order_adjustments a WHERE a.payment_intent_id=t.payment_intent_id AND a.refund_reference=t.provider_transaction_id AND a.status IN ('refund_denied','declined'))) THEN 'Failed refund'
                ELSE 'Matched' END";
    }

    public function reviewPayment(Request $request, int $intent): RedirectResponse
    {
        $data = $request->validate(['decision' => 'required|in:open,resolved', 'reason' => 'required|string|max:500', 'current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $intent, $data): void {
            $row = DB::table('payment_intents')->lockForUpdate()->where('id', $intent)->firstOrFail();
            abort_if(DB::table('orders')->where('id', $row->order_id)->where('user_id', $request->user()->id)->exists(), 403);
            $finding = DB::table('payment_intents')->where('id', $intent)->selectRaw($this->finding().' AS finding')->first()->finding;
            $last = DB::table('payment_reviews')->where('payment_intent_id', $intent)->latest('id')->first();
            $open = $last?->decision === 'open';
            $clean = in_array($finding, ['Matched', 'Not captured', 'Failed payment'], true);
            abort_unless($data['decision'] === 'open' ? ! $open && ! $clean : $open && $clean, 409, 'Recheck the payment before recording this decision.');
            DB::table('payment_reviews')->insert(['payment_intent_id' => $intent, 'actor_id' => $request->user()->id, 'finding' => $finding, 'reason' => $data['reason'], 'decision' => $data['decision'], 'created_at' => now()]);
            $this->audit($request, 'admin.payment.'.$data['decision'], ['payment_intent_id' => $intent]);
        }, 3);

        return back()->with('status', 'Payment review recorded.');
    }

    public function accountStatement(Request $request, SellerAccount $seller, SellerStatement $statements, MarketplaceExport $export): StreamedResponse
    {
        abort_unless($request->user()->hasAdminPermission('payouts.view'), 403);
        $data = $request->validate(['from' => 'required|date_format:Y-m-d', 'until' => 'required|date_format:Y-m-d|after_or_equal:from', 'format' => 'required|in:csv,xlsx']);
        $query = $statements->query($seller->id, $data['from'], $request->date('until')->addDay()->toDateString());
        $this->audit($request, 'admin.finance.statement.export', ['seller_account_id' => $seller->id, 'from' => $data['from'], 'until' => $data['until']], 200);

        return $export->download($query, SellerStatement::COLUMNS, 'seller-'.$seller->id.'-'.$data['from'].'-'.$data['until'], $data['format']);
    }

    public function report(Request $request, string $section): View|StreamedResponse
    {
        [$table,$columns] = self::REPORTS[$section];
        if ($section === 'payouts') {
            abort_unless($request->user()->hasAdminPermission('payouts.view'), 403);
        }
        $data = $request->validate([...ReportFilters::dates($request), 'number' => 'nullable|string|max:16', 'event_key' => 'nullable|string|max:100', 'provider_payment_id' => 'nullable|string|max:255', 'provider_transaction_id' => 'nullable|string|max:255', 'provider' => 'nullable|string|max:255', 'transaction_type' => 'nullable|string|max:255', 'kind' => 'nullable|string|max:255', 'request_key' => 'nullable|string|max:255',  'format' => 'nullable|in:csv,xlsx', 'seller_account_id' => 'nullable|integer|min:1', 'seller_order_id' => 'nullable|integer|min:1', 'order_id' => 'nullable|integer|min:1', 'status' => 'nullable|string|max:40', 'processing_status' => 'nullable|string|max:40', 'category_id' => 'nullable|integer|min:1', 'payment_intent_id' => 'nullable|integer|min:1']);
        $options = $request->validate(['totals' => 'nullable|boolean', 'page' => 'nullable|integer|min:1', 'currency' => 'nullable|string|size:3|alpha:ascii', 'reconciliation' => 'nullable|string|max:50', 'seller_settlement_id' => 'nullable|integer|min:1']);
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
            $check = $this->finding();
            $latest = 'SELECT r.decision FROM payment_reviews r WHERE r.payment_intent_id=payment_intents.id ORDER BY r.id DESC LIMIT 1';
            $query->selectRaw('('.self::REFUNDS.') AS refunded_minor, ('.$latest.') AS last_review');
            array_push($columns, 'refunded_minor', 'last_review');
            $query->selectRaw($check.' as reconciliation');
            $columns[] = 'reconciliation';
            if ($section === 'discrepancies') {
                $query->whereRaw("(($check) NOT IN ('Matched','Not captured','Failed payment') OR ($latest)='open')");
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
        if (in_array($section, ['collections', 'adjustments'], true)) {
            $filters[] = 'seller_account_id';
            if (isset($data['seller_account_id'])) {
                $query->whereIn('seller_order_id', DB::table('seller_orders')->select('id')->where('seller_account_id', $data['seller_account_id']));
            }
        }
        if (in_array($section, ['transactions', 'payments', 'discrepancies', 'gst-review', 'order-summaries'], true)) {
            $filters[] = 'seller_account_id';
            if (isset($data['seller_account_id'])) {
                $sellerOrders = ReportFilters::exclusiveOrders((int) $data['seller_account_id']);
                if ($section === 'transactions') {
                    $query->whereIn('payment_intent_id', DB::table('payment_intents')->select('id')->whereIn('order_id', $sellerOrders));
                } else {
                    $query->whereIn($section === 'gst-review' ? 'id' : 'order_id', $sellerOrders);
                }
            }
        }
        if ($section === 'transactions') {
            $query->selectSub(DB::table('payment_intents')->select('currency')->whereColumn('payment_intents.id', 'payment_transactions.payment_intent_id'), 'currency')
                ->selectRaw('CAST(ROUND(amount * 100) AS SIGNED) AS amount_minor');
            array_push($columns, 'currency', 'amount_minor');
            $filters[] = 'currency';
            if (isset($options['currency'])) {
                $query->whereIn('payment_intent_id', DB::table('payment_intents')->select('id')->where('currency', strtoupper($options['currency'])));
            }
        }
        if ($section === 'earned-commissions') {
            $query->selectRaw('amount_minor-commission_minor AS net_minor');
            $columns[] = 'net_minor';
        }
        if ($section === 'payouts') {
            $filters[] = 'seller_settlement_id';
            if (isset($options['seller_settlement_id'])) {
                $query->where('seller_settlement_id', $options['seller_settlement_id']);
            }
        }
        if (in_array($section, ['payments', 'discrepancies'], true)) {
            array_push($filters, 'reconciliation', 'currency');
            if (isset($options['currency'])) {
                $query->where('currency', strtoupper($options['currency']));
            }
            if (isset($options['reconciliation'])) {
                $query->whereRaw("($check) = ?", [$options['reconciliation']]);
            }

        }
        if ($section === 'webhooks') {
            $request->validate(['seller_account_id' => 'prohibited']);
        }
        $settings = app(StorefrontContent::class)->settings();
        $financeTimezone = $settings['finance_timezone'] ?? config('app.timezone');
        $currencyLabels = $settings['currency_labels'] ?? [];
        ReportFilters::period($query, $request, timezone: $financeTimezone);
        if ($section === 'commissions') {
            $query->selectRaw('COALESCE((SELECT active FROM commission_rule_events WHERE commission_rule_id = commission_rules.id ORDER BY id DESC LIMIT 1), 1) as enabled');
            $columns[] = 'enabled';
        }
        if ($section === 'ledger') {
            $query->selectRaw('amount_minor - commission_minor as net_minor');
            $columns[] = 'net_minor';
            $options = $request->validate(['references' => 'nullable|boolean', 'entry_type' => 'nullable|in:sale,reversal,credit,debit,other', 'statement_id' => 'nullable|integer|min:1']);
            $type = "CASE WHEN order_adjustment_id IS NOT NULL THEN 'reversal'
                WHEN event_key LIKE 'manual-%' AND amount_minor > 0 THEN 'credit'
                WHEN event_key LIKE 'manual-%' AND amount_minor < 0 THEN 'debit'
                WHEN event_key LIKE 'order-%' THEN 'sale' ELSE 'other' END";
            $claim = ' FROM settlement_entries e JOIN seller_settlements s ON s.id=e.seller_settlement_id
                WHERE e.claimed_ledger_id=seller_ledger.id AND e.ledger_id=seller_ledger.id
                AND s.seller_account_id=seller_ledger.seller_account_id';
            if (isset($options['entry_type'])) {
                $query->whereRaw("($type) = ?", [$options['entry_type']]);
            }
            if (isset($options['statement_id'])) {
                $query->whereRaw("(SELECT s.id $claim) = ?", [$options['statement_id']]);
            }
            if (! isset($data['format']) || $request->boolean('references')) {
                $query->addSelect('order_adjustment_id')->selectRaw("$type as entry_type, (SELECT s.id $claim) as statement_id, (SELECT s.status $claim) as statement_status");
                array_push($columns, 'order_adjustment_id', 'entry_type', 'statement_id', 'statement_status');
            }
            array_push($filters, 'entry_type', 'statement_id');
        }
        $project = null;
        if ($section === 'invoice-gst') {
            $query->selectRaw('(SELECT o.order_number FROM orders o WHERE o.id = seller_orders.order_id) AS order_number');
            $query->selectRaw('(SELECT o.currency FROM orders o WHERE o.id=seller_orders.order_id) AS currency');
            $columns = [...$columns, 'currency', 'order_number', 'review', ...InvoiceTaxReport::columns()];
            $project = app(InvoiceTaxReport::class);
        }
        if ($section === 'payouts') {
            $filters[] = 'payout_id';
            $request->validate(['payout_id' => 'nullable|integer|min:1']);
            if ($request->filled('payout_id')) {
                $query->where('id', $request->integer('payout_id'));
            }
            $project = static function (object $row): object {
                $row->request_key = '****'.substr($row->request_key, -6);

                return $row;
            };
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
        $totals = FinancialTotals::forReport($section);
        $export = isset($data['format']);
        $this->audit($request, 'admin.finance.'.$section.($export ? '.export' : '.view'), [], 200);
        if ($export) {
            if (in_array($section, ['settlements', 'collections', 'adjustments'], true)) {
                $project = static function (object $row) use ($section): object {
                    if ($section === 'settlements') {
                        $row->reason = null;
                    } else {
                        $field = $section === 'collections' ? 'reference' : 'refund_reference';
                        if ($row->$field !== null) {
                            $row->$field = strlen($row->$field) > 4 ? '****'.substr($row->$field, -4) : '****';
                        }
                    }

                    return $row;
                };
            }

            return app(MarketplaceExport::class)->download($query, $columns, 'marketplace-'.$section, $data['format'], $project, $request->boolean('totals') ? $totals : null);
        }
        if ($totals) {
            foreach (app(MarketplaceExport::class)->records(clone $query, $project) as $row) {
                $totals->add($row);
            }
        }
        if ($section === 'ledger') {
            $query->addSelect('lines');
        }
        $records = $query->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString();
        if ($project !== null) {
            if ($project instanceof InvoiceTaxReport) {
                $project->prepare($records->getCollection());
            }
            $records->through($project);
        }
        $ids = $records->getCollection()->pluck('id');
        $events = collect();
        $accounts = [];
        if (in_array($section, ['payments', 'discrepancies'], true)) {
            $events = DB::table('payment_reviews')->whereIn('payment_intent_id', $ids)->latest('id')->get()->groupBy('payment_intent_id');
        }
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

        return view('admin.finance', compact('financeTimezone', 'currencyLabels', 'section', 'totals', 'columns', 'records', 'filters', 'sections', 'events', 'accounts', 'canReview'));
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
            $note = DB::table('admin_notes')->insertGetId(['order_id' => $group->order_id, 'author_id' => $request->user()->id, 'body' => 'Ledger #'.$id.' Â· '.$data['reason'], 'created_at' => now()]);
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
        $data = $request->validate(['selected' => 'sometimes|array|min:1|max:30', 'selected.*' => 'required|integer|min:1|distinct']);
        $selected = array_map('intval', $data['selected'] ?? []);
        $canPrepare = $request->user()->hasAdminPermission('finance.reconcile')
            && $seller->status === 'approved' && ! $seller->users()->whereKey($request->user()->id)->exists();
        abort_if($selected && ! $canPrepare, 403);
        $orders = DB::table('seller_orders')->where('seller_account_id', $seller->id)->where('status', 'delivered')->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['id'], 'orders')->appends($request->except('selected', 'orders'));
        $lines = $review->eligible($seller->id, $orders->getCollection()->pluck('id')->all(), null, false);
        $preview = $lines->only($selected);
        abort_unless($preview->count() === count($selected), 409, 'Selection is not eligible on this page.');
        $fingerprint = $review->fingerprint($seller->id, $preview);
        $batches = DB::table('seller_settlements')->where('seller_account_id', $seller->id)->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['*'], 'batches')->withQueryString();
        $entries = DB::table('settlement_entries as e')->join('seller_ledger as l', 'l.id', '=', 'e.ledger_id')->where('l.seller_account_id', $seller->id)->whereIn('e.seller_settlement_id', $batches->getCollection()->pluck('id'))->get(['e.seller_settlement_id', 'e.ledger_id', 'e.claimed_ledger_id', 'l.seller_account_id', 'l.id', 'l.seller_order_id', 'l.amount_minor', 'l.commission_minor'])->groupBy('seller_settlement_id');
        $counts = DB::table('settlement_entries')->whereIn('seller_settlement_id', $batches->getCollection()->pluck('id'))
            ->selectRaw('seller_settlement_id, count(*) as total')->groupBy('seller_settlement_id')->pluck('total', 'seller_settlement_id');
        $matches = $batches->getCollection()->mapWithKeys(fn (object $batch): array => [
            $batch->id => $counts->get($batch->id) === $entries->get($batch->id, collect())->count()
                && $review->statementMatches($batch, $entries->get($batch->id, collect())),
        ]);
        $this->audit($request, 'admin.settlements.view', ['seller_account_id' => $seller->id], 200);

        return view('admin.settlements', compact('seller', 'orders', 'lines', 'batches', 'entries', 'matches', 'preview', 'fingerprint', 'canPrepare'));
    }

    public function prepare(Request $request, int $seller, SettlementReview $review): RedirectResponse
    {
        $data = $request->validate(['preview' => 'sometimes|required|string|size:64', 'orders' => 'required|array|min:1|max:30', 'orders.*' => 'required|integer|min:1|distinct']);
        DB::transaction(function () use ($request, $review, $data, $seller): void {
            $id = $review->prepare($request->user(), $seller, array_map('intval', $data['orders']), $data['preview'] ?? null);
            $this->audit($request, 'admin.settlement.pending', ['seller_account_id' => $seller, 'settlement_id' => $id]);
        }, 3);

        return redirect()->route('admin.settlements', $seller)->with('status', 'Statement prepared for review.');
    }

    public function decide(Request $request, int $seller, int $batch, SettlementReview $review): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'status' => 'required|in:approved,rejected', 'reason' => 'required|string|max:500']);
        DB::transaction(function () use ($request, $review, $data, $seller, $batch): void {
            $review->decide($request->user(), $seller, $batch, $data['status'], $data['reason']);
            $this->audit($request, 'admin.settlement.'.$data['status'], ['seller_account_id' => $seller, 'settlement_id' => $batch]);
        }, 3);

        return back()->with('status', 'Settlement review recorded.');
    }

    private function audit(Request $request, string $action, array $references, int $status = 302): void
    {
        DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => $action, 'method' => $request->method(), 'entities' => json_encode($references, JSON_THROW_ON_ERROR), 'response_status' => $status, 'created_at' => now()]);
    }
}
