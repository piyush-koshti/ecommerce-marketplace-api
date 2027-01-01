<x-admin-shell :title="$editing ? 'Edit customer' : 'Customer details'">
    <x-slot:breadcrumb>Operations / <a class="underline" href="{{ route('admin.customers') }}">Customers</a> / #{{ $account->id }}</x-slot:breadcrumb>
    <x-slot:actions>
        <div class="admin-tools">
            <a href="{{ route('admin.customers') }}"><x-admin-icon name="back" /> Back to customers</a>
            @if(!$editing && auth()->user()->hasAdminPermission('customers.update'))
                <a class="primary" href="{{ route('admin.customers.edit',$account) }}"><x-admin-icon name="edit" /> Edit customer</a>
            @endif
        </div>
        @if($editing)
            <x-admin-form-actions :cancel="route('admin.customers.show',$account)">Save changes</x-admin-form-actions>
        @endif
    </x-slot:actions>

    <div class="grid min-w-0 gap-4 [overflow-wrap:anywhere]">
        <section class="flex flex-wrap items-center gap-4 rounded-xl bg-white p-5">
            <span aria-hidden="true" class="grid size-14 place-items-center rounded-full bg-teal-100 text-xl font-bold text-teal-900">{{ str($account->name)->initials()->upper()->limit(2,'') }}</span>
            <div class="min-w-0 grow">
                <h2 class="text-xl font-semibold">{{ $account->name }} #{{ $account->id }}</h2>
                <p class="text-sm text-slate-600">Registered {{ $account->created_at?->timezone('Asia/Kolkata')->format('d M Y, H:i T') ?? 'date unavailable' }}</p>
            </div>
            <x-admin-badge :state="$account->suspended_at ? 'suspended' : 'active'" />
            <x-admin-badge :state="$account->email_verified_at ? 'email_verified' : 'email_unverified'" />
        </section>

        <div class="grid items-start gap-4 lg:grid-cols-2">
            <section class="grid min-w-0 gap-3 rounded-xl bg-white p-5">
                <h2 class="font-semibold">Customer group</h2>
                <p>{{ $group?->name ?? 'None' }} {{ $assigned ? '(assigned)' : '(automatic)' }} {{ $group && !$group->active ? '(inactive)' : '' }}</p>
                @if($editing)
                    <form id="management-form" method="post" action="{{ route('admin.groups.assign',$account) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="previous" value="{{ $assigned ?? 0 }}">
                        <label>Assignment for #{{ $account->id }}
                            <select name="group_id" class="block w-full rounded-lg border p-3">
                                <option value="">Follow default</option>
                                @foreach($groups as $option)
                                    @if($option->active || $assigned===$option->id)
                                        <option value="{{ $option->id }}" @selected($assigned===$option->id)>{{ $option->name }}{{ $option->active ? '' : ' (inactive)' }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </label>
                        @error('group_id')<p role="alert" class="text-red-800">{{ $message }}</p>@enderror
                        <p class="mt-2 text-sm text-slate-600">Save changes applies only to this assignment. Personal and address information is read-only.</p>
                    </form>
                @endif
            </section>
            @if(auth()->user()->hasAdminPermission('customers.update'))
                <section class="grid min-w-0 gap-3 rounded-xl bg-white p-5">
                    <h2 class="font-semibold">Account access</h2>
                    <details @if($errors->has('current_password')) open @endif>
                        <summary class="cursor-pointer font-semibold text-teal-800">{{ $account->suspended_at ? 'Activate' : 'Suspend' }} account</summary>
                        <form class="mt-4 grid gap-3" method="post" action="{{ route('admin.customers.update',$account) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $account->suspended_at ? 'active' : 'suspended' }}">
                            <label>Your password *<input name="current_password" type="password" autocomplete="current-password" required></label>
                            @error('current_password')<p role="alert" class="text-red-800">{{ $message }}</p>@enderror
                            <button>Confirm {{ $account->suspended_at ? 'activation' : 'suspension' }} for #{{ $account->id }}</button>
                        </form>
                    </details>
                </section>
            @endif
            @if($canSeeContact)
                <section class="grid min-w-0 gap-2 rounded-xl bg-white p-5">
                    <h2 class="font-semibold">Contact and custom fields</h2>
                    <p>{{ $account->email }}</p>
                    @if($account->mobile)<p>{{ $account->mobile }}</p>@endif
                    @foreach($answers->get(0,[]) as $field)
                        <p>{{ $field->label }} &middot; {{ $field->answer }}</p>
                    @endforeach
                </section>
            @endif
            <section class="grid min-w-0 gap-2 rounded-xl bg-white p-5">
                <h2 class="font-semibold">Shipping and billing locations</h2>
                @forelse($account->addresses as $address)
                    <div>
                        @if($address->is_default)<x-admin-badge state="default_shipping" />@endif
                        @if($address->is_default_billing)<x-admin-badge state="default_billing" />@endif
                        <p>{{ $address->city }}, {{ $address->state }} &middot; {{ $address->postal_code }} &middot; {{ $address->country_code }}</p>
                        @foreach($answers->get($address->id,[]) as $field)
                            <p>{{ $field->label }} &middot; {{ $field->answer }}</p>
                        @endforeach
                    </div>
                @empty
                    <p>No saved addresses.</p>
                @endforelse
            </section>
        </div>
        @if($events)
            <section class="min-w-0 rounded-xl bg-white p-5">
                <h2 class="font-semibold">Orders, returns and refunds</h2>
                <a class="underline" href="{{ route('admin.customer.history',$account) }}">Order and return history</a>
                @include('admin.customer-events')
            </section>
        @endif
        @if($tickets)
            <section class="grid gap-3 rounded-xl bg-white p-5">
                <h2 class="font-semibold">Support tickets</h2>
                @forelse($tickets as $ticket)
                    <p><a class="underline" href="{{ route('admin.support',['ticket'=>$ticket->id]) }}">#{{ $ticket->id }} {{ $ticket->subject }}</a> <x-admin-badge :state="$ticket->status" /></p>
                @empty
                    <p>No tickets.</p>
                @endforelse
                @if($tickets->hasPages())<x-admin-pages :records="$tickets" />@endif
            </section>
        @endif
        @if($notes)
            <section class="rounded-xl bg-white px-5 pb-5">
                <x-admin-notes subject="customer" :record="$account->id" :notes="$notes" />
                @if($notes->hasPages())<x-admin-pages :records="$notes" />@endif
            </section>
        @endif
    </div>
</x-admin-shell>
