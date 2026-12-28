<x-admin-shell title="Product reviews">
    <form class="grid gap-4 sm:grid-cols-2">
        <x-admin-size :reset="true" />
        <label>Product ID<input type="number" min="1" name="product_id" value="{{ request('product_id') }}"></label>
        <label>Customer ID<input type="number" min="1" name="user_id" value="{{ request('user_id') }}"></label>
        <label>Status<select name="status">
            <option value="">All</option>
            @foreach(['pending','approved','hidden','rejected'] as $status)
                <option @selected(request('status') === $status) value="{{ $status }}">{{ ucfirst($status) }}</option>
            @endforeach
        </select></label>
        <button>Filter reviews</button>
    </form>
    @forelse($reviews as $review)
        <article class="my-4 grid gap-3 rounded-xl bg-white p-5 [overflow-wrap:anywhere]">
            <h2 class="font-semibold">{{ $review->name }} · {{ $review->rating }}/5 · {{ $review->status }}</h2>
            <p>Customer #{{ $review->user_id }} · Verified purchase · Order item #{{ $review->order_item_id }}</p>
            <p>{{ $review->body }}</p>
            @foreach($events->get($review->id, []) as $event)
                <p>{{ $event->created_at }} · Moderator #{{ $event->actor_id }} · {{ $event->previous }} → {{ $event->status }} · {{ $event->reason }}</p>
            @endforeach
            @if($review->status !== 'rejected' && $review->user_id !== auth()->id())
                <form class="grid gap-3" method="post" action="{{ route('admin.rating.review',$review->id) }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ \App\Http\Controllers\Api\V1\Shopping\ReviewController::revision($review) }}">
                    <label>Decision<select name="status" required>
                        <option value="">Select</option>
                        @if($review->status === 'approved')
                            <option value="hidden">Hide</option>
                        @else
                            <option value="approved">Approve</option>
                            <option value="rejected">Reject</option>
                        @endif
                    </select></label>
                    <label>Reason visible to the customer<input name="reason" required maxlength="500"></label>
                    <button>Save review decision</button>
                </form>
            @endif
        </article>
    @empty
        <p>No matching reviews.</p>
    @endforelse
    <x-admin-pages :records="$reviews" />
</x-admin-shell>
