@extends('layouts.storefront')
@section('content')
<section class="auth-shell container"><div class="auth-card">
    <p class="eyebrow">YOUR MARKETPLACE ACCOUNT</p>
    <h1>Choose a new password</h1>
    <p class="muted">Use the email and token from your password reset link.</p>
    <form class="auth-form" data-auth-form="reset-password">
        
<input type="hidden" name="token" value="{{ request('token') }}">
<label>Email address<input name="email" type="email" required value="{{ request('email') }}"></label>
<label>New password<input name="password" type="password" required minlength="8"></label>
<label>Confirm new password<input name="password_confirmation" type="password" required minlength="8"></label>

        <button class="button button-primary button-wide" type="submit">Reset password</button>
        <p class="form-message" data-form-message role="status"></p>
    </form>
    <div class="auth-links"><a href="{{ route('storefront.auth',['page'=>'login']) }}">Back to sign in</a></div>
</div></section>
@endsection
