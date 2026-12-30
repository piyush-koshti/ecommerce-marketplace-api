<x-admin-shell title="Email Templates">
    <x-admin-filters>
        <x-slot:create>
            <a class="primary" href="{{ route('admin.templates.create') }}"><x-admin-icon name="plus" /> Add email template</a>
        </x-slot:create>
        <form class="flex flex-wrap items-end gap-3"><label>Search templates<input name="search" value="{{ request('search') }}"></label><x-admin-size :chronological="true" /><button>Apply Filters</button><a href="{{ route('admin.templates') }}">Clear Filters</a></form>
    </x-admin-filters>
    <div class="overflow-x-auto rounded-xl bg-white"><table class="w-full text-left [&_td]:p-3 [&_th]:p-3">
        <thead><tr><th>Version</th><th>Event</th><th>Template</th><th>Revision type</th><th>Staff</th><th>Action</th></tr></thead>
        @forelse($rows as $row)
            <tr><td>#{{ $row->id }}</td><td>{{ $row->topic }}</td><td>{{ $row->template_name }}</td>
            <td><span class="admin-badge">{{ str_starts_with($row->topic,'draft_')?'Draft':($row->active?'Published':'Inactive') }}</span></td>
            <td>#{{ $row->actor_id }}</td><td><a class="underline" href="{{ route('admin.templates.edit',preg_replace('/^draft_/','',$row->topic)) }}">Edit event</a></td></tr>
        @empty <tr><td colspan="6">No matching versions. Add a template to customise a default.</td></tr> @endforelse
    </table></div><x-admin-pages :records="$rows" />
</x-admin-shell>
