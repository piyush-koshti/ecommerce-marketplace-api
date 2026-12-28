@props(['records'])
<div class="my-5 space-y-3">
    @if(!$records->hasPages() || $records->isEmpty())
        <p>Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }} {{ $records->total() === 1 ? 'record' : 'records' }}</p>
    @else
        <p class="sm:hidden">Showing {{ $records->firstItem() }} to {{ $records->lastItem() }} of {{ $records->total() }} records</p>
    @endif
    @if($records->isEmpty() && $records->currentPage() > 1)
        <a class="underline" href="{{ $records->url($records->lastPage()) }}">Return to last available page</a>
    @endif
    {{ $records->links() }}
</div>
