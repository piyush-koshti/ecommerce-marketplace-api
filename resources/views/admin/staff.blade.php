<x-admin-shell title="Staff access">
    <x-admin-filters>
        <x-slot:create>
            @if($canManage)<a class="primary" href="{{ route('admin.staff.create') }}"><x-admin-icon name="plus" /> Create staff account</a>@endif
        </x-slot:create>
    <form class="mb-5 flex flex-wrap items-end gap-4">
        <label>Name or email<input name="search" value="{{ request('search') }}"></label>
        <x-admin-size :sortable="true" />
        <button>Search</button>
        <a href="{{ route('admin.staff') }}">Reset filters</a>
    </form>
    </x-admin-filters>
    <div class="overflow-x-auto">
        <table class="w-full bg-white text-left [&_td]:p-4 [&_th]:p-4">
            <thead><tr><th>Staff member</th><th>Roles</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse($accounts as $account)
                    <tr>
                        <td>{{ $account->name }}<small class="block break-all">{{ $account->email }}</small></td>
                        <td>{{ $account->roles->pluck('display_name')->join(', ') }}</td>
                        <td><span class="admin-badge">{{ $account->suspended_at ? 'Suspended' : ($account->email_verified_at ? 'Active' : 'Awaiting verification') }}</span></td>
                        <td>
                            @if($canManage && $account->id !== auth()->id() && $account->roles->count() === 1)
                                <a class="underline" href="{{ route('admin.staff.edit',$account) }}">Edit</a>
                            @endif
                            <a class="underline" href="{{ route('admin.activity',['actor_id'=>$account->id]) }}">Access history</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-admin-empty label="staff" empty="No staff accounts." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-admin-pages :records="$accounts" />
    <section class="mb-6 rounded-xl bg-white p-5">
        <h2 class="mb-4 text-xl font-semibold">Roles and permissions</h2>
        <x-admin-table label="Role permissions" :headings="['Role','Permissions']">
        @forelse($roles as $role)
            <tr><td>{{ $role->display_name }}</td><td>
            <details class="border-t border-line py-3">
                <summary class="cursor-pointer">View permissions ({{ $role->permissions->count() }})</summary>
                <p class="mt-3 break-words text-sm">{{ $role->permissions->pluck('display_name')->sort()->join(' · ') }}</p>
            </details>
            </td></tr>
        @empty
            <tr><td colspan="2">No roles available.</td></tr>
        @endforelse
        </x-admin-table>
    </section>
</x-admin-shell>
