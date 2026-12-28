<x-admin-shell title="Create seller group">
    <a class="underline" href="{{ route('admin.sellers') }}">Cancel and return to sellers</a>
    <form method="post" action="{{ route('admin.seller.group') }}" class="grid gap-2">
        @csrf
        <label>Group name<input name="name" value="{{ old('name') }}" required maxlength="100"></label>
        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
        <button>Create group</button>
    </form>
</x-admin-shell>
