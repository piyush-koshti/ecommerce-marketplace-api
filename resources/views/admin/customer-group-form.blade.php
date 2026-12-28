<x-admin-shell :title="$group ? 'Edit '.$group->name : 'Create customer group'">
    <a class="underline" href="{{ route('admin.groups.index') }}">Cancel and return to groups</a>
    <form method="post" action="{{ route('admin.groups.save', $group?->id) }}" class="my-4 grid gap-3 border-t pt-3 sm:grid-cols-2">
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
        <button>{{ $group ? 'Save '.$group->name : 'Create group' }}</button>
    </form>
</x-admin-shell>
