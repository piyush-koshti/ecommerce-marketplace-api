<x-admin-shell title="Store locations">
    <p>Publish only approved public addresses and contact details. Seller locations are visible only while the seller is approved. Ownership and code are permanent.</p>
    <a class="underline" href="{{ route('storefront.locations') }}">Public directory</a>
    <form class="my-4 flex flex-wrap items-end gap-3">
        <label>Location name<input name="search" value="{{ request('search') }}"></label>
        <label>Seller ID<input name="seller" type="number" min="1" value="{{ request('seller') }}"></label>
        <label>Status<select class="block rounded border p-3" name="state">
            <option value="">All</option>
            @foreach(['active','inactive'] as $state)
                <option value="{{ $state }}" @selected(request('state')===$state)>{{ ucfirst($state) }}</option>
            @endforeach
        </select></label>
        <button>Filter locations</button>
    </form>
    @foreach([null,...$locations->items()] as $location)
        <details class="mb-4 rounded-xl bg-white p-4">
            <summary class="cursor-pointer break-words">{{ $location ? $location->name.' / '.$location->code.' / '.($location->active?'Active':'Inactive') : 'New location' }}</summary>
            <form method="post" class="mt-3 grid gap-4 sm:grid-cols-2" action="{{ route('admin.locations.save',$location?->id) }}">
                @csrf
                <input type="hidden" name="revision" value="{{ $location?->revision ?? 0 }}">
                @if(!$location)
                    <label>Code<input name="code" required maxlength="64" pattern="[a-z0-9]+(-[a-z0-9]+)*"></label>
                    <label>Approved seller ID (blank for marketplace)<input name="seller_account_id" type="number" min="1"></label>
                @else
                    <p>{{ $location->seller_account_id ? 'Seller #'.$location->seller_account_id : 'Marketplace' }}</p>
                @endif
                @foreach(['name'=>['Name',120],'address'=>['Public address',500],'contact'=>['Public contact',180],'hours'=>['Opening hours',240]] as $key=>[$caption,$limit])
                    <label>{{ $caption }}<input name="{{ $key }}" required maxlength="{{ $limit }}" value="{{ $location?->{$key} }}"></label>
                @endforeach
                @foreach(\App\Http\Controllers\AdminSettingsController::DIRECTORY as $key=>$label)
                    <label>{{ $label }}<select class="block w-full rounded border p-3" name="{{ $key }}">
                        <option value="">Unspecified</option>
                        @foreach(array_unique([...($directory[$key]??[]),...($location?->{$key}!==null ? [$location->{$key}] : [])]) as $option)
                            <option @selected($location?->{$key}===$option)>{{ $option }}</option>
                        @endforeach
                    </select></label>
                @endforeach
                <label>Status<select class="block rounded border p-3" name="active">
                    <option value="0">Inactive</option>
                    <option value="1" @selected($location?->active)>Active</option>
                </select></label>
                <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                <button>Save location</button>
            </form>
        </details>
    @endforeach
    @if(!$locations->total())<p>No matching locations.</p>@endif
    {{ $locations->links() }}
</x-admin-shell>
