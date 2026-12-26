<x-admin-shell title="Settings">
    <p class="mb-4">Order currency INR · Application timezone {{ config('app.timezone') }} · Region India</p>
    <p class="mb-4">Checkout pauses apply to new placements. Removing a pause cannot enable a payment method disabled by deployment configuration.</p>
    <a class="mb-4 inline-block underline" href="{{ route('admin.locations') }}">Manage store locations</a>
    <details class="mb-4 rounded-xl bg-white p-5 [overflow-wrap:anywhere]">
        <summary>Recent settings changes</summary>
        <p>Latest ten versions. Field names only.</p>
        @forelse($history as $entry)
            <p class="mt-3">Version {{ $entry['version'] }} by staff #{{ $entry['actor'] }} on {{ $entry['time'] }}</p>
            <p>{{ collect($entry['fields'])->map(fn ($field) => (string) str($field)->headline())->join(', ') ?: 'No field changes' }}</p>
        @empty
            <p>Using deployment defaults.</p>
        @endforelse
    </details>
    <form method="post" action="{{ route('admin.settings.save') }}" enctype="multipart/form-data" class="grid gap-4 rounded-xl bg-white p-5 sm:grid-cols-2">
        @csrf
        <input type="hidden" name="version" value="{{ $version }}">
        @foreach(['brand_name'=>'Marketplace name','contact_email'=>'Contact email','contact_phone'=>'Contact phone','meta_title'=>'Homepage search title','meta_description'=>'Homepage search description','maintenance_message'=>'Maintenance notice'] as $field=>$label)
            <label>{{ $label }}<input name="{{ $field }}" @required($field==='brand_name') value="{{ old($field,$settings[$field]??($field==='brand_name'?config('storefront.brand_name'):'')) }}"></label>
        @endforeach
        <fieldset class="grid gap-3 sm:col-span-2 sm:grid-cols-2">
            <legend>Financial reports</legend>
            <label>Finance timezone<select class="w-full" name="finance_timezone">
                @foreach(\DateTimeZone::listIdentifiers() as $zone)
                    <option @selected(old('finance_timezone',$settings['finance_timezone']??config('app.timezone'))===$zone)>{{ $zone }}</option>
                @endforeach
            </select></label>
            <label>Currency display names<textarea class="block w-full rounded border p-2" name="currency_labels" rows="3" placeholder="INR Indian rupee">{{ old('currency_labels',collect($settings['currency_labels']??[])->map(fn($name,$code)=>$code.' '.$name)->implode("\n")) }}</textarea></label>
            <p class="sm:col-span-2">Enter one uppercase code and name per line. Removing a line restores the code alone. Labels and date filters affect finance reports only. Checkout stays in INR. No amounts are converted.</p>
        </fieldset>
        <fieldset class="grid gap-3 sm:col-span-2 sm:grid-cols-2">
            <legend>Location directory choices</legend>
            <p class="sm:col-span-2">One name per line. Removing a choice preserves existing locations. These labels do not change taxes, shipping or checkout.</p>
            @foreach(\App\Http\Controllers\AdminSettingsController::DIRECTORY as $key=>$label)
                <label>{{ $label }}<textarea class="block w-full rounded border p-2" rows="3" name="directory[{{ $key }}]">{{ old('directory.'.$key,implode("\n",$settings['directory'][$key]??[])) }}</textarea></label>
            @endforeach
        </fieldset>
        <fieldset class="grid gap-3 sm:col-span-2 sm:grid-cols-2">
            <legend>Catalogue display units</legend>
            <label>Length unit<select name="length_unit">
                @foreach(['cm'=>'Centimeter','in'=>'Inch','mm'=>'Millimeter'] as $unit=>$label)
                    <option value="{{ $unit }}" @selected(old('length_unit',$settings['length_unit']??'cm')===$unit)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Weight unit<select name="weight_unit">
                @foreach(['kg'=>'Kilogram','g'=>'Gram','oz'=>'Ounce','lb'=>'Pound'] as $unit=>$label)
                    <option value="{{ $unit }}" @selected(old('weight_unit',$settings['weight_unit']??'kg')===$unit)>{{ $label }}</option>
                @endforeach
            </select></label>
            <p>Display only. Stored millimeters, grams and shipping calculations stay unchanged.</p>
        </fieldset>
        <fieldset class="grid gap-3 sm:col-span-2 sm:grid-cols-2">
            <legend>Return reasons</legend>
            <p class="sm:col-span-2">With no active choices, customers enter a free-text reason. These settings do not change eligibility or trigger refunds.</p>
            @foreach(\App\Support\ReturnReasons::LABELS as $code=>$label)
                <label>{{ $label }}<select class="block w-full rounded border p-3" name="return_reasons[{{ $code }}]">
                    @foreach(['disabled'=>'Inactive','optional'=>'Active, details optional','required'=>'Active, details required'] as $mode=>$caption)
                        <option value="{{ $mode }}" @selected(old('return_reasons.'.$code,$settings['return_reasons'][$code]??'disabled')===$mode)>{{ $caption }}</option>
                    @endforeach
                </select></label>
            @endforeach
        </fieldset>
        <details class="sm:col-span-2">
            <summary class="cursor-pointer">Stock and order display labels, returns and actions</summary>
            <p>Display only. These labels cannot issue credit, refund payments or send replacements.</p>
            <p>Disable a custom label to restore its standard text. Display order affects the order filter. Availability always follows calculated stock.</p>
            @foreach([\App\Support\MarketplaceLabels::STOCK,\App\Support\MarketplaceLabels::ORDERS,\App\Support\MarketplaceLabels::RETURNS,\App\Support\MarketplaceLabels::ACTIONS] as $defaults)
                @foreach($defaults as $code=>$default)
                    <fieldset class="my-3 grid gap-3 border-t py-3 sm:grid-cols-2">
                        <legend>{{ $default }} ({{ $code }})</legend>
                        <label>Label<input required maxlength="70" name="display_labels[{{ $code }}][label]" value="{{ $settings['display_labels'][$code]['label'] ?? $default }}"></label>
                        <label>Description<input maxlength="180" name="display_labels[{{ $code }}][description]" value="{{ $settings['display_labels'][$code]['description'] ?? '' }}"></label>
                        <label>Position<input type="number" min="0" max="999" required name="display_labels[{{ $code }}][position]" value="{{ $settings['display_labels'][$code]['position'] ?? $loop->index }}"></label>
                        <label>Custom label<select class="block rounded border p-3" name="display_labels[{{ $code }}][active]">
                            <option value="1">Enabled</option>
                            <option value="0" @selected(!($settings['display_labels'][$code]['active']??true))>Disabled</option>
                        </select></label>
                    </fieldset>
                @endforeach
            @endforeach
        </details>
        <label>Logo<input type="file" accept="image/jpeg,image/webp,image/png" name="logo"></label>
        <label>Favicon (PNG)<input type="file" accept="image/png" name="favicon"></label>
        @foreach(['pause_checkout'=>'All new orders','pause_online'=>'Online payments','pause_cod'=>'Cash on delivery'] as $field=>$label)
            <label>{{ $label }}<select name="{{ $field }}">
                <option value="0">Follow deployment policy</option>
                <option @selected(old($field,$settings[$field]??false)) value="1">Pause</option>
            </select></label>
        @endforeach
        <label>Daily backup time ({{ config('app.timezone') }})
            <input type="time" name="backup_time" value="{{ old('backup_time',$settings['backup_time']??'') }}">
            Leave blank for the deployment schedule. Requires operator opt-in and a running scheduler.
        </label>
        <label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label>
        <button>Save settings</button>
    </form>
</x-admin-shell>