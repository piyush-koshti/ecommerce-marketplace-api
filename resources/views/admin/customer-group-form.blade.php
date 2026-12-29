<x-admin-shell :title="$group ? 'Edit '.$group->name : 'Create customer group'">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.groups.index')">{{ $group ? 'Save '.$group->name : 'Create group' }}</x-admin-form-actions>
    </x-slot:actions>

    <form id="management-form" method="post" action="{{ route('admin.groups.save', $group?->id) }}" class="my-4 grid gap-3 border-t pt-3 sm:grid-cols-2">
        @csrf
        <input type="hidden" name="revision" value="{{ $group?->revision ?? 0 }}">
        <input type="hidden" name="previous_default" value="{{ $defaultGroup }}">
        <label>Group name<input name="name" required maxlength="100" value="{{ old('name',$group?->name) }}"></label>
        <label>Description<input name="description" maxlength="500" value="{{ old('description',$group?->description) }}"></label>
        <label>Group status<select name="mode" class="block rounded border p-3">
            <option value="inactive">Inactive</option>
            <option value="active" @selected(old('mode',$group?->active && !$group?->default_slot ? 'active' : null)==='active')>Active</option>
            <option value="default" @selected(old('mode',$group?->default_slot ? 'default' : null)==='default')>Active and default</option>
        </select></label>

    </form>
</x-admin-shell>
