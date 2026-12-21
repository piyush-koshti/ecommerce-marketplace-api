@props(['record','action'])
<form method="post" class="grid max-w-lg gap-3" action="{{ $action }}">
    @csrf
    <label>Homepage position · clear to remove priority<input type="number" name="featured_position" min="1" max="100000" value="{{ $record->featured_position }}"></label>
    <label>Start ({{ config('app.timezone') }})<input type="datetime-local" name="featured_from" value="{{ $record->featured_from?->format('Y-m-d\TH:i') }}"></label>
    <label>End ({{ config('app.timezone') }})<input type="datetime-local" name="featured_until" value="{{ $record->featured_until?->format('Y-m-d\TH:i') }}"></label>
    <button>Save homepage placement</button>
</form>
