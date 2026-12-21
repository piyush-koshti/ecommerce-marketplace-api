<x-admin-shell title="Staff access">
    <section class="mb-6 rounded-xl bg-white p-5">
        <h2 class="mb-4 text-xl font-semibold">Roles and permissions</h2>
        @foreach($roles as $role)
            <details class="border-t border-line py-3">
                <summary class="cursor-pointer">{{ $role->display_name }}</summary>
                <p class="mt-3 break-words text-sm">{{ $role->permissions->pluck('display_name')->sort()->join(' · ') }}</p>
            </details>
        @endforeach
    </section>
    @foreach([null, ...$accounts->items()] as $account)
        @continue(!$account && !$canManage)
        <details class="mb-4 rounded-xl bg-white p-5">
            <summary class="cursor-pointer break-words font-semibold">
                @if($account)
                    {{ $account->name }} · {{ $account->roles->pluck('display_name')->join(', ') }} ·
                    {{ $account->suspended_at ? 'Suspended' : ($account->email_verified_at ? 'Active' : 'Awaiting verification') }}
                @else
                    Create staff account
                @endif
            </summary>
            @if($account)
                <p class="mt-3 break-all">{{ $account->email }}</p>
                <a class="underline" href="{{ route('admin.activity',['actor_id'=>$account->id]) }}">Access history</a>
            @else
                <p class="mt-3">The employee must use password recovery and verify their email. This form sends no messages.</p>
            @endif
            @if($canManage && (!$account || ($account->id !== auth()->id() && $account->roles->count() === 1)))
                <form method="post" class="mt-5 grid max-w-lg gap-4" action="{{ route('admin.staff.save', ['account'=>$account?->id]) }}">
                    @csrf
                    @if($account)
                        <input type="hidden" name="version" value="{{ $account->admin_session_version }}">
                    @else
                        <label>Name<input name="name" required></label>
                        <label>Work email<input name="email" type="email" required></label>
                    @endif
                    <label>Role<select class="block w-full rounded-lg border p-3" name="role" required>
                        <option value="">Select a role</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" @selected($account?->roles->contains('id',$role->id))>{{ $role->display_name }}</option>
                        @endforeach
                    </select></label>
                    <label>Status<select class="block w-full rounded-lg border p-3" name="status">
                        <option value="active">Active</option>
                        <option value="suspended" @selected($account?->suspended_at)>Suspended</option>
                    </select></label>
                    <label>Your password<input name="current_password" type="password" required autocomplete="current-password"></label>
                    <button>{{ $account ? 'Confirm access change' : 'Create staff account' }}</button>
                </form>
            @endif
        </details>
    @endforeach
    {{ $accounts->links() }}
</x-admin-shell>
