<x-admin-shell :title="$code ? 'Edit Order Status' : 'Add Order Status'">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.statuses.index')">Save</x-admin-form-actions>
    </x-slot:actions>
    <p>Only the display label can be deactivated. The system state remains available.</p>
    <form id="management-form" method="post" class="grid max-w-xl gap-4 rounded-xl bg-white p-5" action="{{ route('admin.statuses.save',$code) }}">
        @csrf
        @if($code)<strong>{{ $code }}</strong>
        @else
        <label>System state<select name="code">@foreach($states as $key=>$state) @unless($state['configured'])<option @selected(old('code')===$key)>{{ $key }}</option>@endunless @endforeach</select></label>
        @endif
        <label>Display label<input required name="label" value="{{ old('label',$entry['label']??'') }}"></label>
        <label>Description<textarea name="description">{{ old('description',$entry['description']??'') }}</textarea></label>
        <label>Colour<input type="color" name="colour" value="{{ old('colour',$entry['colour']??'#164e63') }}"></label>
        <label>Sort order<input type="number" min="0" max="999" name="position" value="{{ old('position',$entry['position']??10) }}"></label>
        <label><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active',$entry['active']??true))> Active label</label>

    </form>
    @foreach($history as $change)<p>{{ $change->created_at }} &middot; Staff #{{ $change->actor_id }} &middot; {{ json_decode($change->entities)->label }}</p>@endforeach
</x-admin-shell>
