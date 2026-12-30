<x-admin-shell title="Customer fields">
    <a class="underline" href="{{ route('admin.customers') }}">Back to customers</a>
    <p class="my-4">Collect only necessary information. Never request passwords, payment information or identity documents. To replace a question or its options, deactivate it and create a new field with a distinct label. Existing answers stay with the original field.</p>
    <x-admin-filters>
        <x-slot:create>
            <a class="primary" href="{{ route('admin.fields.create') }}"><x-admin-icon name="plus" /> Add New customer field</a>
        </x-slot:create>
    <form class="my-4 flex flex-wrap items-end gap-4">
        <label>Label<input name="search" value="{{ request('search') }}"></label>
        <x-admin-size :sortable="true" />
        <button>Search</button>
        <a href="{{ route('admin.fields.index') }}">Reset filters</a>
    </form>
    </x-admin-filters>
    <div class="overflow-x-auto">
        <table class="w-full bg-white text-left [&_td]:p-4 [&_th]:p-4">
            <thead><tr><th>Label</th><th>Context</th><th>Options</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach($fields as $field)
                    <tr><td>{{ $field->label }}</td><td>{{ ucfirst($field->context) }}</td>
                        <td>{{ implode(', ',json_decode($field->choices,true)) }}</td>
                        <td><span class="admin-badge">{{ $field->active ? 'Active' : 'Inactive' }}</span></td>
                        <td><a class="underline" href="{{ route('admin.fields.edit',$field->id) }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($fields->isEmpty())<x-admin-empty label="customer fields" empty="No customer fields configured." />@endif
    <x-admin-pages :records="$fields" />
</x-admin-shell>
