<x-admin-shell :title="str($section)->headline()">
    <nav aria-label="Financial reports" class="mb-6 flex flex-wrap gap-4">
        <a class="underline" href="{{ route('admin.vouchers') }}">Voucher drafts</a>
        @foreach($sections as $report)
            <a class="underline" href="{{ route('admin.finance',$report) }}">{{ str($report)->headline() }}</a>
        @endforeach
    </nav>
    @if($section === 'invoice-gst')
        <p class="mb-3">Seller orders by creation date, including all issued credits through today. Only the latest version of each document counts. Amounts are INR paise. Credits reduce invoiced tax and do not establish payment or refund completion.</p>
        @php $matched = $records->getCollection()->where('review', 'Reconciled'); @endphp
        <p class="mb-3">This page includes {{ $matched->count() }} reconciled seller orders. {{ $records->count() - $matched->count() }} require review and are excluded from totals.</p>
        @if($matched->isNotEmpty())
            <p class="mb-4 font-semibold">Invoice GST {{ $matched->sum('invoice_tax_minor') }} ? Credited GST {{ $matched->sum('credit_tax_minor') }} ? Net GST {{ $matched->sum('net_tax_minor') }} paise</p>
        @endif
    @endif
    @if($section === 'credit-notes')
        <p class="mb-4">Credit and GST components are positive amounts in INR minor units for each issued version. Blank amounts require review. Do not sum multiple versions of a credit or treat a credit as proof of payment.</p>
    @endif
    @if($section === 'seller-gst')
        <p class="mb-4">One row per seller order. Tax includes that seller?s items and delivery before credits. Review warnings apply to the whole order. Blank amounts require historical review. Do not add these figures to the order GST report.</p>
    @endif
    @if($section === 'gst-review')
        <p class="mb-4">One row per order by creation date, including unpaid and cancelled orders. Tax total is the recorded order amount before refund adjustments. Blank components require pricing review. Pricing checks do not establish statutory compliance.</p>
    @endif
    @if(in_array($section, ['issued-invoices', 'credit-notes', 'order-summaries']))
        <p class="mb-4">Only issued versions are listed. Dates refer to document creation. This register excludes billing details and tax snapshots. Authorized staff can access documents from the order.</p>
    @endif
    @if($section==='ledger' && $canReview)
        <details class="mb-5 rounded-xl bg-white p-5">
            <summary class="cursor-pointer font-semibold">Append an adjustment</summary>
            <p>Use a unique UUID from the approved adjustment. Reuse it if retrying. Amounts are in minor units. This does not alter the original sale or customer payment.</p>
            <form class="mt-4 grid gap-4 sm:grid-cols-2" method="post" action="{{ route('admin.finance.adjust') }}">
                @csrf
                <label>Seller ID<input required type="number" min="1" name="seller_account_id"></label>
                <label>Seller order ID<input required type="number" min="1" name="seller_order_id"></label>
                <label>Direction<select name="direction" required class="block w-full rounded border p-3"><option value="">Choose</option><option value="credit">Credit</option><option value="debit">Debit</option></select></label>
                <label>Amount (minor units)<input required type="number" min="1" name="amount_minor"></label>
                <label>Reference UUID<input required name="reference"></label>
                <label>Reason · visible in private order notes<input name="reason" required maxlength="500"></label>
                <label>Your password<input name="current_password" type="password" autocomplete="current-password" required></label>
                <button>Record adjustment</button>
            </form>
        </details>
    @endif
    @if($section === 'commissions' && $canReview)
        <details class="mb-6 rounded-xl bg-white p-5">
            <summary class="cursor-pointer font-semibold">Add commission terms</summary>
            <p class="my-3">Higher priority applies first. Ties prefer seller, then category, then newest rule. Changes apply only to future snapshots. Times use {{ config('app.timezone') }}.</p>
            <form method="post" action="{{ route('admin.finance.rule') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <label>Scope<select name="marketplace" class="block w-full rounded border p-3"><option value="0">Seller or category</option><option value="1">Marketplace default</option></select></label>
                @foreach(['seller_account_id','category_id','priority','rate_bps','hold_days'] as $field)
                    <label>{{ str($field)->headline() }}<input type="number" name="{{ $field }}" min="0" @required(in_array($field,['priority','rate_bps','hold_days']))></label>
                @endforeach
                <label>Effective from<input type="datetime-local" name="effective_from"></label>
                <label>Effective until<input type="datetime-local" name="effective_until"></label>
                <label>Your password<input type="password" name="current_password" autocomplete="current-password" required></label>
                <button>Append commission rule</button>
            </form>
        </details>
    @endif
    <form class="mb-5 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @foreach([...$filters,'from','until'] as $field)
            <label>{{ str($field)->headline() }}<input type="{{ in_array($field,['from','until'])?'date':'text' }}" name="{{ $field }}" value="{{ request($field) }}"></label>
        @endforeach
        <button>Apply filters</button>
        <a class="underline" href="{{ route('admin.finance',['section'=>$section,'format'=>'csv']+request()->only([...$filters,'from','until'])) }}">Export filtered CSV</a>
        <a class="underline" href="{{ route('admin.finance',['section'=>$section,'format'=>'xlsx']+request()->only([...$filters,'from','until'])) }}">Export filtered Excel</a>
    </form>
    <p class="mb-3 text-sm">Amounts labelled minor use currency subunits. A dash indicates missing or inapplicable information.</p>
    <div class="mb-5 overflow-x-auto rounded-xl bg-white p-4" role="region" tabindex="0" aria-label="Financial records">
        <table class="w-full whitespace-nowrap text-left text-sm [&_td]:p-3 [&_th]:p-3">
            <thead><tr>
                @if(in_array($section,['commissions','settlements','payouts','ledger']))<th>Review</th>@endif
                @foreach($columns as $column)<th>{{ str($column)->headline() }}</th>@endforeach
            </tr></thead>
            <tbody>
                @forelse($records as $row)
                    <tr class="border-t border-line">
                        @if($section==='ledger')
                            <td>
                                <details>
                                    <summary class="cursor-pointer">Commission details #{{ $row->id }}</summary>
                                    @forelse(json_decode($row->lines ?? '[]',true) ?: [] as $item=>$line)
                                        <p>Item #{{ $item }} · Units {{ $line['quantity'] ?? '—' }} · Commission (minor) {{ $line['commission_minor'] ?? 'Review required' }}</p>
                                        @if(isset($line['rule']))
                                            <p>Rule #{{ $line['rule'] }} · {{ $line['rate_bps'] }} basis points · Basis (minor) {{ $line['basis_minor'] }}</p>
                                        @endif
                                    @empty
                                        <p>No item allocation recorded.</p>
                                    @endforelse
                                    <a class="underline" href="{{ route('admin.settlements',$row->seller_account_id) }}">Seller statements</a>
                                </details>
                            </td>
                        @elseif($section==='settlements')
                            <td><a class="underline" href="{{ route('admin.settlements',$row->seller_account_id) }}">Seller statements</a></td>
                        @elseif(in_array($section,['commissions','payouts']))
                            <td class="align-top">
                                <details>
                                    <summary class="cursor-pointer">Review #{{ $row->id }}</summary>
                                    @if($section==='payouts')<p>Account {{ $accounts[$row->id] ?? 'Unavailable' }}</p>@endif
                                    @foreach($events->get($row->id,[]) as $event)
                                        <p class="max-w-xs whitespace-normal break-words">{{ $event->created_at }} · {{ $event->status ?? ($event->active ? 'Enabled' : 'Disabled') }} · {{ $event->reason }}</p>
                                    @endforeach
                                    @if($canReview && ($section==='commissions' || $row->status==='requested'))
                                        <form method="post" action="{{ route($section==='commissions'?'admin.finance.toggle':'admin.finance.payout',$row->id) }}" class="mt-3 grid min-w-52 gap-3">
                                            @csrf
                                            @if($section==='commissions')
                                                <input type="hidden" name="active" value="{{ $row->enabled ? 0 : 1 }}">
                                            @else
                                                <label>Decision<select required name="status" class="block w-full rounded border p-3"><option value="">Choose</option><option value="approved">Approve</option><option value="rejected">Reject</option></select></label>
                                                <p>Records a decision only.</p>
                                            @endif
                                            <label>Reason<input name="reason" required maxlength="500"></label>
                                            <label>Your password<input type="password" name="current_password" required autocomplete="current-password"></label>
                                            <button>{{ $section==='commissions'?($row->enabled?'Disable rule':'Enable rule'):'Record decision' }} #{{ $row->id }}</button>
                                        </form>
                                    @endif
                                </details>
                            </td>
                        @endif
                        @foreach($columns as $column)<td>{{ $row->$column ?? '—' }}</td>@endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) }}">No matching records.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</x-admin-shell>
