<x-admin-shell title="Customer groups">
    <nav class="flex flex-wrap gap-5">
        <a class="underline" href="{{ route('admin.customers') }}">Back to customers</a>
        <a class="underline" href="{{ route('admin.fields.index') }}">Configure customer fields</a>
    </nav>
    <x-admin-filters>
        <x-slot:create>
            <a class="primary" href="{{ route('admin.groups.create') }}"><x-admin-icon name="plus" /> Add New group</a>
        </x-slot:create>
    <form class="my-5 flex flex-wrap items-end gap-4">
        <label>Group name<input name="search" value="{{ request('search') }}"></label>
        <x-admin-size :sortable="true" />
        <button>Search</button>
        <a href="{{ route('admin.groups.index') }}">Reset filters</a>
    </form>
    </x-admin-filters>
    <div class="overflow-x-auto">
        <table class="w-full bg-white text-left [&_td]:p-4 [&_th]:p-4">
            <thead><tr><th>Name</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($groups as $group)
                    <tr><td>{{ $group->name }}</td><td><span class="admin-badge">{{ $group->default_slot ? 'Default' : ($group->active ? 'Active' : 'Inactive') }}</span></td>
                        <td><a class="underline" href="{{ route('admin.groups.edit',$group->id) }}">Edit</a></td></tr>
                @empty
                    <tr><td colspan="3"><x-admin-empty label="groups" empty="No groups saved yet." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-admin-pages :records="$groups" />
</x-admin-shell>
