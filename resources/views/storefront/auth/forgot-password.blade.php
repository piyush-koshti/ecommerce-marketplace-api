@extends('layouts.storefront')
@section('content')
<section class="auth-shell container"><div class="auth-card">
    <p class="eyebrow">YOUR MARKETPLACE ACCOUNT</p>
    <h1>Reset your password</h1>
    <p class="muted">Enter your email and we will send a reset link if the account exists.</p>
    <form class="auth-form" data-auth-form="forgot-password">
        <label>Email address<input name="email" type="email" required autocomplete="email"></label>
        <button class="button button-primary button-wide" type="submit">Send reset link</button>
        <p class="form-message" data-form-message role="status"></p>
    </form>
    <div class="auth-links"><a href="{{ route('storefront.auth',['page'=>'login']) }}">Back to sign in</a></div>
</div></section>
@endsection
