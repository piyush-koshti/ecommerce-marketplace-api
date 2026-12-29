@props(['toolbar'=>false])
@if($toolbar)
    <div class="admin-tools">
        {{ $exports ?? '' }}
        <button class="ms-auto" type="button" data-panel="filters" aria-controls="filters" aria-expanded="false">
            <x-admin-icon name="filter" /> Filter @if(collect(request()->except(['page','per_page','sort']))->filter(fn($value) => filled($value))->isNotEmpty()) · Active @endif
        </button>
        {{ $create ?? '' }}
    </div>
    <div id="filters" class="mb-5 rounded-xl border border-line bg-white p-4" @if(!$errors->any() || $errors->hasAny(['sheet','rows','rows.*'])) hidden @endif>{{ $slot }}</div>
@else
<details class="mb-5 rounded-xl border border-line bg-white p-4" @if($errors->any()) open @endif>
    <summary data-filter-toggle aria-expanded="false" class="cursor-pointer font-semibold">Filter @if(collect(request()->except(['page','per_page','sort']))->filter(fn($value) => filled($value))->isNotEmpty()) · Active @endif</summary>
    <div class="pt-4">{{ $slot }}</div>
</details>
@endif
