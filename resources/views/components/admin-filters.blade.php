    <div class="admin-tools">
        {{ $exports ?? '' }}
        <button class="ms-auto" type="button" data-filter-toggle data-panel="filters" title="Show or hide filters" aria-controls="filters" aria-expanded="false">
            <x-admin-icon name="filter" /> Filter @if(collect(request()->except(['page','per_page','kind']))->filter(fn($value) => filled($value))->isNotEmpty()) · Active @endif
        </button>
        {{ $create ?? '' }}
    </div>
    <div id="filters" class="admin-filter mb-5 rounded-xl border border-line bg-white p-4" @if(!$errors->any() || $errors->hasAny(['sheet','rows','rows.*'])) hidden @endif>{{ $slot }}</div>
