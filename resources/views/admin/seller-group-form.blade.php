<x-admin-shell title="Create seller group">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.sellers')">Create group</x-admin-form-actions>
    </x-slot:actions>

    <form id="management-form" method="post" action="{{ route('admin.seller.group') }}" class="grid gap-2">
        @csrf
        <label>Group name<input name="name" value="{{ old('name') }}" required maxlength="100"></label>
        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>

    </form>
</x-admin-shell>
