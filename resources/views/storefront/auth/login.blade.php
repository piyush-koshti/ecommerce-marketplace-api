@extends('layouts.storefront')
@section('content')
<section class="auth-shell container"><div class="auth-card">
    <p class="eyebrow">YOUR MARKETPLACE ACCOUNT</p>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to continue shopping.</p>
    <form class="auth-form" data-auth-form="login">
        
<label>Email or mobile number<input name="login" required autocomplete="username" placeholder="Email or 10-digit mobile"></label>
<label>Password<input name="password" type="password" required autocomplete="current-password"></label>

        <button class="button button-primary button-wide" type="submit">Sign in</button>
        <p class="form-message" data-form-message role="status"></p>
    </form>
    <div class="auth-links"><a href="{{ route('storefront.auth',['page'=>'register']) }}">Create account</a><a href="{{ route('storefront.auth',['page'=>'forgot-password']) }}">Forgot password?</a></div>
</div></section>
@endsection
