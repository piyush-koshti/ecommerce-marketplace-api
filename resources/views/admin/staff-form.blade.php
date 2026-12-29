<x-admin-shell :title="$account ? 'Edit access for '.$account->name : 'Create staff account'">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.staff')">{{ $account ? 'Confirm access change' : 'Create staff account' }}</x-admin-form-actions>
    </x-slot:actions>

    @if($account)
        <p class="mt-3 break-all">{{ $account->email }}</p>
        <a class="underline" href="{{ route('admin.activity',['actor_id'=>$account->id]) }}">Access history</a>
    @else
        <p class="mt-3">The employee must use password recovery and verify their email. This form sends no messages.</p>
    @endif
        <form id="management-form" method="post" class="mt-5 grid max-w-lg gap-4" action="{{ route('admin.staff.save', ['account'=>$account?->id]) }}">
            @csrf
            @if($account)
                <input type="hidden" name="version" value="{{ $account->admin_session_version }}">
            @else
                <label>Name<input name="name" value="{{ old('name') }}" required></label>
                <label>Work email<input name="email" type="email" value="{{ old('email') }}" required></label>
            @endif
            <label>Role<select class="block w-full rounded-lg border p-3" name="role" required>
                <option value="">Select a role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->name }}" @selected(old('role', $account?->roles->first()?->name) === $role->name)>{{ $role->display_name }}</option>
                @endforeach
            </select></label>
            <label>Status<select class="block w-full rounded-lg border p-3" name="status">
                <option value="active">Active</option>
                <option value="suspended" @selected(old('status', $account?->suspended_at ? 'suspended' : 'active') === 'suspended')>Suspended</option>
            </select></label>
            <label>Your password<input name="current_password" type="password" required autocomplete="current-password"></label>

        </form>
</x-admin-shell>
