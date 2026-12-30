<x-admin-shell title="Store locations">
    <p>Publish only approved public addresses and contact details. Seller locations are visible only while the seller is approved. Ownership and code are permanent.</p>
    <a class="underline" href="{{ route('storefront.locations') }}">Public directory</a>
    <x-admin-filters>
        <x-slot:create>
            <a class="primary" href="{{ route('admin.locations.create') }}"><x-admin-icon name="plus" /> New location</a>
        </x-slot:create>
    <form class="my-4 flex flex-wrap items-end gap-3">
        <x-admin-size :sortable="true" />
        <label>Location name<input name="search" value="{{ request('search') }}"></label>
        <label>Seller ID<input name="seller" type="number" min="1" value="{{ request('seller') }}"></label>
        <label>Status<select class="block rounded border p-3" name="state">
            <option value="">All</option>
            @foreach(['active','inactive'] as $state)
                <option value="{{ $state }}" @selected(request('state')===$state)>{{ ucfirst($state) }}</option>
            @endforeach
        </select></label>
        <button>Filter locations</button>
        <a href="{{ route('admin.locations') }}">Reset filters</a>
    </form>
    </x-admin-filters>
    <div class="overflow-x-auto">
        <table class="w-full bg-white text-left [&_td]:p-4 [&_th]:p-4">
            <thead><tr><th>Location / Code / Status</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach($locations as $location)
                    <tr><td>{{ $location->name.' / '.$location->code.' / '.($location->active?'Active':'Inactive') }}</td>
                        <td><a class="underline" href="{{ route('admin.locations.edit',$location->id) }}">Edit</a></td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if(!$locations->total())<x-admin-empty label="locations" empty="No locations saved yet." :filters="['search','state','seller']" />@endif
    <x-admin-pages :records="$locations" />
</x-admin-shell>
