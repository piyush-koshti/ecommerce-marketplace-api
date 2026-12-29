<x-admin-shell title="Create voucher draft">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.vouchers')">Save draft</x-admin-form-actions>
    </x-slot:actions>
    <p>No funds or external messages are issued. Redemption remains disabled.</p>

    <form id="management-form" class="grid gap-4 sm:grid-cols-2" method="post" action="{{ route('admin.vouchers.save') }}">
        @csrf
        <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
        <input type="hidden" name="currency" value="INR">
        <label>Recipient email<input type="email" maxlength="254" name="recipient" value="{{ old('recipient') }}" required></label>
        <label>Value in paise<input type="number" min="1" max="999999999999" name="value_minor" value="{{ old('value_minor') }}" required></label>
        <label>Planned issue date<input type="date" name="issue_on" value="{{ old('issue_on') }}" required></label>
        <label>Expiry date (optional)<input type="date" name="expires_on" value="{{ old('expires_on') }}"></label>
        <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>

    </form>
</x-admin-shell>
