@props(['sortable' => false, 'reset' => false, 'chronological' => false])
@if($chronological)
    <label>Sort records
        <select name="sequence">
            <option value="">Newest first</option>
            <option value="oldest" @selected(request('sequence')==='oldest')>Oldest first</option>
        </select>
    </label>
@endif
@if($sortable)
    <label>Sort by
        <select name="sort" class="block rounded-lg border p-3">
            <option value="">Default order</option>
            @foreach(['name'=>'A to Z', 'reverse'=>'Z to A', 'newest'=>'Newest first', 'oldest'=>'Oldest first'] as $key=>$label)
                <option value="{{ $key }}" @selected(request('sort') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
@endif
<label>Records per page
    <select name="per_page" class="block rounded-lg border p-3">
        @foreach(\App\Support\AdminPagination::SIZES as $size)
            <option @selected($size === \App\Support\AdminPagination::size())>{{ $size }}</option>
        @endforeach
    </select>
</label>
@if($reset)
    <a class="underline" href="{{ url()->current() }}">Reset filters</a>
@endif
