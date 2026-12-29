<x-admin-shell title="Product Reviews">
    <p>Moderate verified customer feedback. Catalogue approval is under Products.</p>
    <x-admin-filters :toolbar="true">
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
        <label>Rating<select name="rating"><option value="">All ratings</option>
            @foreach(range(5,1) as $stars)<option value="{{ $stars }}" @selected(request('rating')==$stars)>{{ $stars }} stars</option>@endforeach
        </select></label>
        <label>Sort<select name="sort">
            @foreach(['newest','oldest','highest','lowest'] as $sort)<option @selected(request('sort')===$sort) value="{{ $sort }}">{{ ucfirst($sort) }}</option>@endforeach
        </select></label>
        <button>Apply filters</button><a href="{{ route('admin.ratings') }}">Clear filters</a>
    </form>
    </x-admin-filters>
    <div class="overflow-x-auto rounded-xl bg-white">
    <table class="w-full text-left"><thead><tr><th class="p-4">Product and customer</th><th>Feedback and history</th><th>Moderation</th></tr></thead><tbody>
    @forelse($reviews as $review)
        <tr class="border-t border-line"><td class="min-w-48">
            <h2 class="font-semibold">{{ $review->name }} · {{ $review->rating }}/5 · <x-admin-badge :state="$review->status" /></h2>
            <p>Customer #{{ $review->user_id }} · Verified purchase · Order item #{{ $review->order_item_id }}</p>
            </td><td class="min-w-56 [overflow-wrap:anywhere]"><p>{{ $review->body }}</p>
            @foreach($events->get($review->id, []) as $event)
                <p>{{ $event->created_at }} · Moderator #{{ $event->actor_id }} · {{ $event->previous }} → {{ $event->status }} · {{ $event->reason }}</p>
            @endforeach
            </td><td class="min-w-64">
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
        </td></tr>
    @empty
        <tr><td colspan="3" class="text-center"><strong>No matching reviews.</strong><p>Try clearing filters or check back after a verified purchase.</p></td></tr>
    @endforelse
    </tbody></table></div>
    <x-admin-pages :records="$reviews" />
</x-admin-shell>
