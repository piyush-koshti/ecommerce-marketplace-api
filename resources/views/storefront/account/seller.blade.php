@extends('layouts.storefront')
@section('title','Seller workspace')
@section('content')
@inject('mediaPolicy', 'App\Support\CatalogueMedia')
<section data-image-limit="{{ $mediaPolicy->fileBytes }}" data-policy="{{ $mediaPolicy->mib }}" class="container page-shell" data-portal data-review="{{ request()->routeIs('storefront.seller.review') ? 1 : (request()->routeIs('storefront.finance.review') ? 2 : 0) }}">
    <div class="flex flex-wrap justify-between gap-4 items-center mb-6">
        <div><p class="eyebrow">MARKETPLACE</p><h1>{{ request()->routeIs('storefront.seller.review') ? 'Business verification' : (request()->routeIs('storefront.finance.review') ? 'Financial review' : 'Seller workspace') }}</h1></div>
        <details class="relative"><summary class="cursor-pointer">My account</summary>
            <div class="grid gap-3 bg-white border rounded-xl p-4 absolute right-0 z-10 min-w-48">
                <a href="{{ route('storefront.profile') }}">Profile</a>
                <a href="{{ route('storefront.security') }}">Security</a>
                <a href="{{ route('storefront.notifications') }}">Notifications</a>
                <button class="text-button" data-seller-logout>Sign out</button>
            </div>
        </details>
    </div>
    <div data-invites class="grid gap-2"></div>
    <div role="status" data-portal-status class="py-3">Loading your workspace…</div>
    <div class="grid lg:grid-cols-[14rem_minmax(0,1fr)] gap-6">
        <aside class="bg-slate-900 text-white rounded-2xl p-5 self-start grid gap-4" data-sidebar hidden>
            <label>Business<select class="w-full bg-white text-slate-900 p-2 rounded-lg mt-2" data-business></select></label>
            <nav class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1" aria-label="Seller tools">
                <a href="#overview"><x-admin-icon name="store" /> Overview</a><a href="#orders"><x-admin-icon name="bag" /> Orders</a><a href="#inventory">Inventory</a>
                <a href="{{ route('storefront.cancellations') }}">Returns &amp; cancellations</a>
                <a href="#catalogue">Catalogue</a><a href="#offers">Offers</a><a href="#bulk">Bulk updates</a>
                <a href="{{ route('storefront.checkout-rules') }}">Shipping and coupons</a><a href="#reports">Reports</a>
                <a href="#finance">Finance</a><a href="#business">Business details</a><a href="#staff">Staff</a><a href="#email">Email templates</a>
                <a href="#register">Register business</a>
            </nav>
        </aside>
        <div class="min-w-0" data-workspace></div>
    </div>
    <template data-registration>
        <form data-register class="shopping-panel grid gap-5 md:grid-cols-2">
            <div class="md:col-span-2">
                <p class="eyebrow">STEP 1 · REGISTRATION</p>
                <h2>Register a business</h2>
                <p>Verify your email first. Next, submit your business address, bank details and verification documents for approval before selling.</p>
            </div>
            <label>Legal business name<input name="legal_business_name" required maxlength="200"></label>
            <label>Store name<input name="display_name" required maxlength="200"></label>
            <label>Business type<input name="business_type" required maxlength="80"></label>
            <label>Contact email<input name="contact_email" type="email" required></label>
            <p class="field-error md:col-span-2" role="alert"></p>
            <button class="button button-primary md:col-span-2">Register and continue</button>
        </form>
    </template>
    <template data-profile>
        <form data-submit-profile class="shopping-panel grid gap-4 sm:grid-cols-2">
            <h2 class="sm:col-span-2">Business verification</h2>
            <label>Store name<input name="display_name" required maxlength="200"></label>
            <label>Contact email<input name="contact_email" type="email" required></label>
            <label>Phone<input name="contact_mobile" inputmode="numeric" required></label>
            <label>Business address<textarea name="address" required maxlength="500"></textarea></label>
            <label>GSTIN<input name="gstin" maxlength="15" @required(config('marketplace.onboarding.gst'))></label>
            <label>Beneficiary<input name="holder" required maxlength="120"></label>
            <label>Bank account<input name="bank_account" type="password" inputmode="numeric" autocomplete="off" required></label>
            <label>IFSC<input name="ifsc" maxlength="11" required></label>
            <label>Business proof · PDF, PNG or JPG<input type="file" name="document" accept=".png,.jpg,.jpeg,.pdf" @required(config('marketplace.onboarding.document'))></label>
            <label>Store description<textarea name="store_description" maxlength="500"></textarea></label>
            <label><input type="checkbox" name="show_store" value="1"> Show approved logo and description on product pages</label>
            <label>Store logo<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
            <button class="button">Submit for approval</button>
        </form>
    </template>
</section>
@endsection
