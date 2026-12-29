<x-admin-shell :title="$location ? 'Edit '.$location->name : 'Add location'">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.locations')">{{ $location ? 'Update' : 'Save' }} location</x-admin-form-actions>
    </x-slot:actions>

    <form id="management-form" method="post" class="mt-3 grid gap-4 sm:grid-cols-2" action="{{ route('admin.locations.save',$location?->id) }}">
        @csrf
        <input type="hidden" name="revision" value="{{ $location?->revision ?? 0 }}">
        @if(!$location)
            <label>Code<input name="code" value="{{ old('code') }}" required maxlength="64" pattern="[a-z0-9]+(-[a-z0-9]+)*"></label>
            <label>Approved seller ID (blank for marketplace)<input name="seller_account_id" value="{{ old('seller_account_id') }}" type="number" min="1"></label>
        @else
            <p>{{ $location->seller_account_id ? 'Seller #'.$location->seller_account_id : 'Marketplace' }}</p>
        @endif
        @foreach(['name'=>['Name',120],'address'=>['Public address',500],'contact'=>['Public contact',180],'hours'=>['Opening hours',240]] as $key=>[$caption,$limit])
            <label>{{ $caption }}<input name="{{ $key }}" required maxlength="{{ $limit }}" value="{{ old($key,$location?->{$key}) }}"></label>
        @endforeach
        @foreach(\App\Http\Controllers\AdminSettingsController::DIRECTORY as $key=>$label)
            <label>{{ $label }}<select class="block w-full rounded border p-3" name="{{ $key }}">
                <option value="">Unspecified</option>
                @foreach(array_unique([...($directory[$key]??[]),...($location?->{$key}!==null ? [$location->{$key}] : [])]) as $option)
                    <option @selected(old($key,$location?->{$key})===$option)>{{ $option }}</option>
                @endforeach
            </select></label>
        @endforeach
        <label>Status<select class="block rounded border p-3" name="active">
            <option value="0">Inactive</option>
            <option value="1" @selected(old('active',$location?->active))>Active</option>
        </select></label>
        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>

    </form>
</x-admin-shell>
