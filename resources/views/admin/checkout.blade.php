<x-admin-shell :title="['shipping'=>'Shipping rules','coupon'=>($editing ? 'Edit marketplace coupon' : (request()->routeIs('admin.checkout.create') ? 'Add marketplace coupon' : 'Coupons')),'tax'=>'GST rules'][$type]">
    @if($type === 'shipping')
        <p class="mb-4">Use a six-digit PIN or * for all other destinations. Marketplace delivery restrictions apply to every seller. Within each scope an exact PIN takes priority. A seller rule sets the charge for that seller only. Free shipping starts at the threshold after discounts.</p>
    @elseif($type === 'tax')
        <p class="mb-4">Each offer has one GST rule. Saving replaces its current terms. The class identifies the rate in the pricing snapshot. Leave the destination state blank for all supported states. The start is inclusive and the end is exclusive. Outside these limits checkout stays blocked until a matching rule is available. Existing orders keep their recorded terms.</p>
    @endif
        @php
            $settings = $editing?->settings ?? $source?->settings ?? [];
            $fields = match ($type) {
                'tax'=>['hsn'=>'HSN','rate'=>'GST rate (%)','tax_class'=>'Tax class (optional)','destination_state'=>'Destination state code (optional)','effective_from'=>'Effective from (optional)','effective_until'=>'Effective until (optional)'],
                'shipping'=>['charge'=>'Shipping charge','free_above'=>'Free from INR (optional)','state_code'=>'State code (optional)','gst_rate'=>'GST rate (%)'],
                'coupon'=>['value'=>'Discount value','maximum_discount'=>'Maximum discount','minimum'=>'Minimum subtotal','usage_limit'=>'Total usage limit','customer_limit'=>'Per-customer limit','starts_at'=>'Start with UTC offset','ends_at'=>'End with UTC offset','product_ids'=>'Product IDs, comma separated','customer_ids'=>'Customer IDs, comma separated','customer_group_ids'=>'Active customer group IDs, comma separated','category_ids'=>'Category IDs, comma separated','offer_ids'=>'Seller offer IDs, comma separated'],
            };
            $money=fn ($value)=>$value===null?'—':'₹'.number_format((float)$value,2);
            $boolean = [1=>'Yes',0=>'No'];
            $modes = ['inclusive'=>'Inclusive','exclusive'=>'Exclusive'];
            $options = match ($type) {
                'tax'=>['mode'=>$modes],
                'shipping'=>['serviceable'=>$boolean,'gst_mode'=>$modes],
                'coupon'=>['active'=>$boolean,'kind'=>['fixed'=>'Fixed','percentage'=>'Percentage'],'registered_only'=>$boolean,'reduces_taxable_value'=>$boolean],
            };
        @endphp
    @if($editing || $source || request()->routeIs('admin.checkout.create'))
        <h2 class="my-4 text-xl font-semibold">{{ $editing ? 'Edit '.$editing->code : ($type==='coupon'?'New coupon':'New marketplace rule') }}</h2>
        <x-slot:actions>
            <x-admin-form-actions :cancel="route('admin.checkout',$type)">{{ $type==='coupon'?'Save':'Save marketplace rule' }}</x-admin-form-actions>
        </x-slot:actions>
        @if($source)
            <p>Copied from offer #{{ $source->code }}. Review all terms and enter a new offer ID. Changes to this copy will not affect the source.</p>
        @endif
        <form id="management-form" method="post" action="{{ route('admin.checkout.save',$type) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
            @csrf
            <input type="hidden" name="revision" value="{{ $revision }}">
            <label>{{ ['shipping'=>'PIN code or *','coupon'=>'Coupon code','tax'=>'Offer ID'][$type] }}
                <input required name="code" @readonly($editing) value="{{ $editing?->code ?? old('code') }}">
            </label>
            @foreach($options as $field=>$choices)
                <label>{{ str($field)->headline() }}
                    <select name="{{ $field }}" @required($field!=='gst_mode')>
                        <option value="">Choose</option>
                        @foreach($choices as $key=>$choice)
                            @php($selected = old($field,$settings[$field] ?? null))
                            <option value="{{ $key }}" @selected($selected!==null && (string)(is_bool($selected)?(int)$selected:$selected)===(string)$key)>{{ $choice }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            @if($type === 'coupon')
                <p class="col-span-full">Leave a restriction blank to allow all. Each filled list must match. Customer and group restrictions require sign-in. Only one coupon applies per order.</p>
            @endif
            @foreach($fields as $field=>$label)
                @php($value = old($field, $settings[$field] ?? null))
                <label>{{ $label }}
                    <input name="{{ $field }}" value="{{ is_array($value)?implode(',',array_filter($value,'is_scalar')):$value }}" @required(in_array($field,['hsn','rate','charge','value','starts_at','ends_at'],true))>
                    @if(in_array($field,['starts_at','ends_at','effective_from','effective_until'],true))
                        <span class="text-sm">YYYY-MM-DDTHH:MM:SS+HH:MM</span>
                    @endif
                </label>
            @endforeach
            <label>Current password<input type="password" autocomplete="current-password" required name="current_password"></label>
        </form>
    @else
    <x-admin-filters>
        <x-slot:create>
            <a class="primary" href="{{ route('admin.checkout.create',$type) }}"><x-admin-icon name="plus" /> {{ $type==='coupon'?'Add Coupon':'New marketplace rule' }}</a>
        </x-slot:create>
    <form class="mb-5 grid gap-4 sm:grid-cols-3">
        <x-admin-size :chronological="true" />
        <label>Exact code<input name="code" value="{{ request('code') }}"></label>
        @if($type === 'tax')
            <label>Filter by tax class<input name="tax_class" maxlength="80" value="{{ request('tax_class') }}"></label>
        @endif
        <label>Seller ID (0 for marketplace)<input type="number" name="seller" min="0" value="{{ request('seller') }}"></label>
        @if($type==='coupon')
            @foreach(['scope'=>['marketplace','seller'],'status'=>['active','inactive'],'kind'=>['percentage','fixed']] as $field=>$choices)
                <label>{{ $field==='kind'?'Discount type':ucfirst($field) }}
                    <select name="{{ $field }}"><option value="">All</option>
                        @foreach($choices as $choice)
                            <option value="{{ $choice }}" @selected(request($field)===$choice)>{{ ucfirst($choice) }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        @endif
        <button>Filter rules</button>
        <a class="underline" href="{{ route('admin.checkout',$type) }}">Reset filters</a>
    </form>
    </x-admin-filters>

    @if($type==='coupon')
        <div class="coupon-list">
        <x-admin-table label="Coupon" :headings="['Code / scope','Discount','Order limits','Usage limits','Validity','Actions']">
            @forelse($rules as $rule)
                @php($terms=$rule->settings)
                <tr>
                    <td><strong>{{ $rule->code }}</strong>
                        <small>{{ $rule->scope?'Seller #'.$rule->scope:'Marketplace' }}</small>
                    </td>
                    <td>{{ $terms['kind']==='fixed'?$money($terms['value']):(float)$terms['value'].'%' }}
                        <small>{{ ucfirst($terms['kind']) }}</small>
                    </td>
                    <td>Min {{ $money($terms['minimum']??null) }}
                        <small>Max discount {{ $money($terms['maximum_discount']??null) }}</small>
                    </td>
                    <td>Total {{ $terms['usage_limit']??'Unlimited' }}
                        <small>Per customer {{ $terms['customer_limit']??'Unlimited' }}</small>
                    </td>
                    <td>{{ $terms['active']?'Active':'Inactive' }}
                        @foreach(['starts_at'=>'Start','ends_at'=>'End'] as $date=>$label)
                            <small>{{ $label }} {{ \Illuminate\Support\Carbon::parse($terms[$date])->format('d M Y, H:i P') }}</small>
                        @endforeach
                    </td>
                    <td>
                        @if(!$rule->scope)
                            <a href="{{ route('admin.checkout.edit',[$type,$rule->id]) }}" aria-label="Edit {{ $rule->code }}"><x-admin-icon name="edit" /> Edit</a>
                        @else
                            Seller managed
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">No coupons found.</td></tr>
            @endforelse
        </x-admin-table>
        </div>
    @else
    <x-admin-table label="Rule"  :headings="['Rule', 'Configuration', 'Actions']">
        @forelse($rules as $rule)
            <tr><td>
            <h2 class="font-semibold">{{ $rule->code }} · {{ $rule->scope ? 'Seller #'.$rule->scope : 'Marketplace' }}</h2>
                </td><td>
                <dl class="my-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach(array_intersect_key($rule->settings,$fields+$options) as $key=>$setting)
                        <div><dt class="text-sm text-slate-600">{{ str($key)->headline() }}</dt>
                            <dd>{{ is_array($setting)?implode(', ',$setting):(is_bool($setting)?($setting?'Yes':'No'):($setting??'—')) }}</dd>
                        </div>
                    @endforeach
                </dl>
                </td><td>
                @if(!$rule->scope)
                    <a class="underline" href="{{ route('admin.checkout.edit',[$type,$rule->id]) }}">Edit {{ $rule->code }}</a>
                    @if($type === 'tax' && !empty($rule->settings['tax_class']))
                        <a class="ml-3 underline" href="{{ route('admin.checkout',['type'=>$type,'copy'=>$rule->id]) }}">Reuse class from offer #{{ $rule->code }}</a>
                    @endif
                @endif
            </td></tr>
        @empty
            <tr><td colspan="3"><p>No rules found.</p></td></tr>
        @endforelse
    </x-admin-table>
    @endif
    <x-admin-pages :records="$rules" />
    @if($redemptions)
        <h2 class="mt-6 font-semibold">Redemptions for coupons on this page</h2>
        <x-admin-table label="Coupon" :headings="['Coupon', 'Order']">
        @forelse($redemptions as $usage)
            <tr><td>
                <p>{{ $usage->code }}</p>
                </td><td>
                <p>Order #{{ $usage->order_id }} · {{ \Illuminate\Support\Carbon::parse($usage->created_at)->format('d M Y, H:i') }}</p>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No recorded redemptions.</p></td></tr>
        @endforelse
    </x-admin-table>
        <x-admin-pages :records="$redemptions" />
    @endif
    @endif
</x-admin-shell>
