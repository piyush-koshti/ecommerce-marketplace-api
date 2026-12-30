<x-admin-shell :title="ucfirst($section)">
    <x-admin-filters>
        <x-slot:create>
            @if($canCreate)<a class="primary" href="{{ route('admin.taxonomy.create',$section) }}"><x-admin-icon name="plus" /> Add New {{ str($section)->singular()->ucfirst() }}</a>@endif
        </x-slot:create>
    <form class="mb-6 flex flex-wrap items-end gap-4">
        <label>Name<input name="search" value="{{ request('search') }}"></label>
        <label>{{ $section === 'attributes' ? 'Filterable' : 'Active' }}
            <select name="state" class="block rounded-lg border p-3">
                <option value="">All</option>
                <option value="yes" @selected(request('state')==='yes')>Yes</option>
                <option value="no" @selected(request('state')==='no')>No</option>
            </select>
        </label>
        @if($section === 'attributes')
            <label>Exact group<input name="group" maxlength="100" value="{{ request('group') }}"></label>
            <label>Value type filter<input name="type" maxlength="40" value="{{ request('type') }}"></label>
        @endif
        <label>Sort by
            <select name="sort" class="block rounded-lg border p-3">
                @foreach(['name'=>'Name A to Z','reverse'=>'Name Z to A','newest'=>'Newest first','oldest'=>'Oldest first'] as $key=>$label)
                    <option value="{{ $key }}" @selected(request('sort')===$key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <x-admin-size />
        <button>Apply Filters</button> <a class="underline" href="{{ request()->url() }}">Clear Filters</a>
    </form>
    </x-admin-filters>
    <div class="overflow-x-auto rounded-xl bg-white">
        <table class="w-full text-left [&_td]:p-4 [&_th]:p-4">
            <thead class="bg-slate-200"><tr><th>Name</th><th>Slug</th><th>{{ $section === 'attributes' ? 'Value type' : 'Status' }}</th>@if($canUpdate)<th>Actions</th>@endif</tr></thead>
            <tbody>
                @foreach($records as $record)
                    <tr class="border-b">
                        <td><strong>{{ $record->name }}</strong>
                            @if($section==='attributes' && $record->group_name) [{{ $record->group_name }}] @endif
                            @if($section==='categories' && $record->parent)<small class="block">Parent {{ $record->parent->name }}</small>@endif
                        </td>
                        <td class="text-slate-600">{{ $record->slug }}</td>
                        <td><span class="admin-badge">{{ $section === 'attributes' ? $record->data_type : ($record->is_active ? 'Active' : 'Inactive') }}</span></td>
                        @if($canUpdate)<td><a class="underline" href="{{ route('admin.taxonomy.edit',[$section,$record]) }}">Edit<span class="sr-only"> {{ $record->name }}</span></a></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($records->isEmpty())<x-admin-empty :label="$section" :empty="'No '.$section.' saved yet.'" :filters="['search','state','group','type']" />@endif
    <x-admin-pages :records="$records" />
</x-admin-shell>
