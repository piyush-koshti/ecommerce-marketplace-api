@props(['label', 'empty', 'filters' => ['search']])
@if(request()->anyFilled($filters))
    <p>No matching {{ $label }}. Try changing or clearing the filters.</p>
@else
    <p>{{ $empty }}</p>
@endif
