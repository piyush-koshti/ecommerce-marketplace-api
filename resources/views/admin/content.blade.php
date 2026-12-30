<x-admin-shell title="Storefront content">
    <nav class="mb-4 flex flex-wrap gap-4" aria-label="Content types">
        @foreach(['page'=>'Pages','faq'=>'Questions','banner'=>'Banners'] as $key=>$label)
            <a class="underline" href="{{ route('admin.content',['kind'=>$key]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <x-admin-filters>
        <x-slot:create>
            <a class="primary" href="{{ route('admin.content.create',['kind'=>$kind]) }}"><x-admin-icon name="plus" /> Add New {{ $kind }}</a>
        </x-slot:create>
    <form class="my-5 flex flex-wrap items-end gap-4">
        <input type="hidden" name="kind" value="{{ $kind }}">
        <label>Title<input name="search" value="{{ request('search') }}"></label>
        <x-admin-size :sortable="true" />
        <button>Search</button>
        <a href="{{ route('admin.content',['kind'=>$kind]) }}">Reset filters</a>
    </form>
    </x-admin-filters>
    <div class="overflow-x-auto">
        <table class="w-full bg-white text-left [&_td]:p-4 [&_th]:p-4">
            <thead><tr><th>Position</th><th>Publication</th><th>Title</th></tr></thead>
            <tbody>
                @forelse($records as $record)
                    <tr><td>{{ $record->position }}</td><td>{{ $record->active?'Enabled':'Draft or disabled' }}</td>
                        <td><a class="underline" href="{{ route('admin.content.edit',$record->id) }}">Edit {{ $record->title }}</a></td></tr>
                @empty
                    <tr><td colspan="3"><x-admin-empty label="content" empty="No content saved." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-admin-pages :records="$records" />
</x-admin-shell>
