<x-admin-shell title="Order Statuses">
    <a class="mb-4 inline-block rounded-lg bg-teal-800 p-3 text-white" href="{{ route('admin.statuses.create') }}">Add Order Status</a>
    <x-admin-filters>
        <form class="flex flex-wrap items-end gap-3">
            <x-admin-size />
            <label>Search<input name="search" value="{{ request('search') }}"></label>
            <label>Sort<select name="sort">@foreach(['position','label','code'] as $key)<option @selected(request('sort')===$key)>{{ $key }}</option>@endforeach</select></label>
            <button>Apply Filters</button><a href="{{ route('admin.statuses.index') }}">Clear Filters</a>
        </form>
    </x-admin-filters>
    <div class="overflow-x-auto rounded-xl bg-white">
    <table class="w-full text-left [&_td]:p-3 [&_th]:p-3">
        <thead><tr><th>Order</th><th>System state</th><th>Display label</th><th>Override</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($records as $row)
        <tr class="border-t"><td>{{ $row['position'] }}</td><td>{{ $row['code'] }}</td>
        <td><span style="color:{{ $row['colour'] }}">&#9679;</span> {{ $row['label'] }}<br>{{ $row['description'] }}</td>
        <td>{{ !$row['configured'] ? 'Default' : ($row['active'] ? 'Active' : 'Inactive') }}</td>
        <td><a class="underline" href="{{ route('admin.statuses.edit',$row['code']) }}">Edit</a></td></tr>
        @empty <tr><td colspan="5">No matching statuses</td></tr> @endforelse
        </tbody>
    </table>
    </div>
    <x-admin-pages :records="$records" />
</x-admin-shell>
