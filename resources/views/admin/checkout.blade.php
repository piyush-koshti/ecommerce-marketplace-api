<x-admin-shell :title="['shipping'=>'Shipping rules','coupon'=>'Coupons','tax'=>'GST rules'][$type]">
    <form class="mb-5 grid gap-4 sm:grid-cols-3">
        <label>Exact code<input name="code" value="{{ request('code') }}"></label>
        <label>Seller ID (0 for marketplace)<input type="number" name="seller" min="0" value="{{ request('seller') }}"></label>
        <button>Filter rules</button>
    </form>
    <details class="rounded-xl bg-white p-5" @if($editing || $errors->any()) open @endif>
        <summary class="cursor-pointer font-semibold">{{ $editing ? 'Edit marketplace rule' : 'New marketplace rule' }}</summary>
        @php
            $settings = $editing?->settings ?? [];
            $fields = match ($type) {
                'tax'=>['hsn'=>'HSN','rate'=>'GST rate (%)'],
                'shipping'=>['charge'=>'Shipping charge','free_above'=>'Free above (optional)','state_code'=>'State code (optional)','gst_rate'=>'GST rate (%)'],
                'coupon'=>['value'=>'Discount value','maximum_discount'=>'Maximum discount','minimum'=>'Minimum subtotal','usage_limit'=>'Total usage limit','customer_limit'=>'Per-customer limit','starts_at'=>'Start with UTC offset','ends_at'=>'End with UTC offset','category_ids'=>'Category IDs, comma separated','offer_ids'=>'Seller offer IDs, comma separated'],
            };
            $boolean = [1=>'Yes',0=>'No'];
            $modes = ['inclusive'=>'Inclusive','exclusive'=>'Exclusive'];
            $options = match ($type) {
                'tax'=>['mode'=>$modes],
                'shipping'=>['serviceable'=>$boolean,'gst_mode'=>$modes],
                'coupon'=>['active'=>$boolean,'kind'=>['fixed'=>'Fixed','percentage'=>'Percentage'],'registered_only'=>$boolean,'reduces_taxable_value'=>$boolean],
            };
        @endphp
        <form method="post" action="{{ route('admin.checkout.save',$type) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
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
            @foreach($fields as $field=>$label)
                @php($value = $settings[$field] ?? null)
                <label>{{ $label }}
                    <input name="{{ $field }}" value="{{ old($field,is_array($value)?implode(',',$value):$value) }}" @required(in_array($field,['hsn','rate','charge','value','starts_at','ends_at'],true))>
                    @if(in_array($field,['starts_at','ends_at'],true))
                        <span class="text-sm">YYYY-MM-DDTHH:MM:SS+HH:MM</span>
                    @endif
                </label>
            @endforeach
            <label>Current password<input type="password" autocomplete="current-password" required name="current_password"></label>
            <button>Save marketplace rule</button>
        </form>
    </details>
    @forelse($rules as $rule)
        <article class="mt-4 rounded-xl bg-white p-5 [overflow-wrap:anywhere]">
            <h2 class="font-semibold">{{ $rule->code }} · {{ $rule->scope ? 'Seller #'.$rule->scope : 'Marketplace' }}</h2>
            <dl class="my-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(array_intersect_key($rule->settings,$fields+$options) as $key=>$setting)
                    <div><dt class="text-sm text-slate-600">{{ str($key)->headline() }}</dt>
                        <dd>{{ is_array($setting)?implode(', ',$setting):(is_bool($setting)?($setting?'Yes':'No'):($setting??'—')) }}</dd>
                    </div>
                @endforeach
            </dl>
            @if(!$rule->scope)
                <a class="underline" href="{{ route('admin.checkout',['type'=>$type,'edit'=>$rule->id]) }}">Edit {{ $rule->code }}</a>
            @endif
        </article>
    @empty
        <p>No rules found.</p>
    @endforelse
    {{ $rules->links() }}
    @if($redemptions)
        <h2 class="mt-6 font-semibold">Redemptions for coupons on this page</h2>
        @forelse($redemptions as $usage)
            <p>{{ $usage->code }} · Order #{{ $usage->order_id }} · {{ $usage->created_at }}</p>
        @empty
            <p>No recorded redemptions.</p>
        @endforelse
        {{ $redemptions->links() }}
    @endif
</x-admin-shell>
