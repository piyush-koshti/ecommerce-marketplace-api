@props(['record','action'])
<form method="post" class="grid max-w-lg gap-3" action="{{ $action }}">
    @csrf
    <p class="text-sm text-slate-700">
        @if(!$record->featured_position)
            Standard order
        @elseif($record->featured_until && $record->featured_until->isPast())
            Priority expired
        @elseif($record->featured_from && $record->featured_from->isFuture())
            Priority scheduled
        @else
            Active priority {{ $record->featured_position }}
        @endif
    </p>
    <p class="text-sm">Lower positions appear first. Only available products appear. Clearing the position removes its schedule.</p>
    <label>Homepage position · clear to remove priority<input type="number" name="featured_position" min="1" max="100000" value="{{ old('featured_position',$record->featured_position) }}"></label>
    <label>Start ({{ config('app.timezone') }})<input type="datetime-local" name="featured_from" value="{{ old('featured_from',$record->featured_from?->format('Y-m-d\TH:i')) }}"></label>
    <label>End ({{ config('app.timezone') }})<input type="datetime-local" name="featured_until" value="{{ old('featured_until',$record->featured_until?->format('Y-m-d\TH:i')) }}"></label>
    <button>Save homepage placement</button>
</form>
