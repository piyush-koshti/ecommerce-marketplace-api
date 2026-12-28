<x-admin-shell title="Settlement statements">
    <h2 class="text-xl font-semibold">{{ $seller->legal_business_name }}</h2>
    <p class="my-4">Statements match eligible ledger entries. Approval records reconciliation only. It does not transfer funds or change payout reservations.</p>
    <a class="underline" href="{{ route('admin.balance',$seller) }}">Check seller balance and exceptions</a>
    @php($review = auth()->user()->hasAdminPermission('finance.reconcile'))
    <form class="my-5 grid gap-4 rounded-xl bg-white p-5" method="get" action="{{ route('admin.settlements',$seller) }}">
        <input type="hidden" name="orders" value="{{ $orders->currentPage() }}">
        <h2 class="font-semibold">Eligible orders on this page</h2>
        @forelse($lines as $id=>$line)
            <label class="flex items-center gap-3 break-all">
                @if($canPrepare)<input class="max-w-5" name="selected[]" type="checkbox" value="{{ $id }}" @checked($preview->has($id))>@endif
                {{ $line['order'] }} / INR {{ number_format($line['net']/100,2) }}
            </label>
        @empty
            <p>No eligible entries here. Check reconciliation or browse other delivery pages.</p>
        @endforelse
        @if($canPrepare && $lines->isNotEmpty())<button>Preview selected orders</button>@endif
    </form>
    @if($preview->isNotEmpty())
        <form method="post" action="{{ route('admin.settlements.prepare',$seller) }}" class="my-5 grid gap-3 rounded-xl bg-white p-5">
            @csrf
            <input type="hidden" name="preview" value="{{ $fingerprint }}">
            <h2 class="font-semibold">Statement preview</h2>
            @foreach($preview as $id=>$line)
                <input type="hidden" name="orders[]" value="{{ $id }}">
                <p class="break-all">{{ $line['order'] }} / Ledger entries {{ implode(', ', $line['entries']) }}</p>
            @endforeach
            <p>Amount INR {{ number_format($preview->sum('amount')/100,2) }} / Commission INR {{ number_format($preview->sum('commission')/100,2) }}</p>
            <strong>Statement net INR {{ number_format($preview->sum('net')/100,2) }}</strong>
            <p>Only the orders listed in this preview will be claimed. Preview again after changing your selection.</p>
            <button>Prepare statement for review</button>
        </form>
    @endif
    <x-admin-pages :records="$orders" />
    @foreach($batches as $batch)
        <article class="my-4 rounded-xl bg-white p-5">
            <h2 class="text-lg font-semibold">#{{ $batch->id }} · {{ $batch->status }} · INR {{ number_format($batch->net_minor/100,2) }}</h2>
            <p>{{ $batch->created_at }} · Prepared by #{{ $batch->created_by }}</p>
            @if($matches->get($batch->id))
                <p>Ledger total and claims match this statement.</p>
                @if($batch->status === 'approved')
                    @foreach(['csv','xlsx'] as $format)
                        <a class="mr-3 underline" href="{{ route('admin.settlements.statement', [$seller, $batch->id, 'format' => $format]) }}">Statement #{{ $batch->id }} {{ strtoupper($format) }}</a>
                    @endforeach
                @endif
            @else
                <p role="alert">Review required. Ledger entries, amounts or claims do not match this statement.</p>
            @endif
            @foreach($entries->get($batch->id,[]) as $entry)
                <p class="my-2">Order group #{{ $entry->seller_order_id }} · Entry #{{ $entry->id }} · Amount {{ number_format($entry->amount_minor/100,2) }} · Fee {{ number_format($entry->commission_minor/100,2) }}</p>
            @endforeach
            @if($batch->reviewed_by)<p>Reviewed by #{{ $batch->reviewed_by }} · {{ $batch->updated_at }} · {{ $batch->reason }}</p>@endif
            @if($review && $batch->status==='pending')
                <form class="mt-5 grid max-w-lg gap-3" method="post" action="{{ route('admin.settlements.decide',[$seller,$batch->id]) }}">
                    @csrf
                    @if($batch->created_by === auth()->id())
                        <p>Another finance reviewer must approve this statement.</p>
                    @endif
                    <label>Decision<select class="block w-full rounded border p-3" required name="status"><option value="">Choose</option>
                        @if($matches->get($batch->id) && $batch->created_by !== auth()->id())
                            <option value="approved">Approve</option>
                        @endif
                        <option value="rejected">Reject</option></select></label>
                    <label>Reason<input required name="reason" maxlength="500"></label>
                    <label>Your password<input type="password" name="current_password" required autocomplete="current-password"></label>
                    <button>Record decision for #{{ $batch->id }}</button>
                </form>
            @endif
        </article>
    @endforeach
    <x-admin-pages :records="$batches" />
</x-admin-shell>
