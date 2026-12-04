@extends('layouts.storefront')
@section('content')
<section class="auth-shell container"><div class="auth-card">
    <p class="eyebrow">YOUR MARKETPLACE ACCOUNT</p>
    <h1>Verify email with OTP</h1>
    <p class="muted">Enter your email and the six-digit code sent to it.</p>
    <form class="auth-form" data-auth-form="verify-otp">
        
<label>Email address<input name="email" type="email" required></label>
<label>OTP<input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>

        <button class="button button-primary button-wide" type="submit">Verify OTP</button><button class="button button-secondary button-wide" type="button" data-send-otp>Send / resend OTP</button>
        <p class="form-message" data-form-message role="status"></p>
    </form>
    <div class="auth-links"><a href="{{ route('storefront.auth',['page'=>'login']) }}">Back to sign in</a></div>
</div></section>
@endsection
