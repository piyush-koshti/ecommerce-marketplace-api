<details class="mb-5 rounded-xl border border-line bg-white p-4" @if($errors->any()) open @endif>
    <summary data-filter-toggle aria-expanded="false" class="cursor-pointer font-semibold">Filter @if(collect(request()->except(['page','per_page','sort']))->filter(fn($value) => filled($value))->isNotEmpty()) · Active @endif</summary>
    <div class="pt-4">{{ $slot }}</div>
</details>
