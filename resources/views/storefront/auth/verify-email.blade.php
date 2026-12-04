@extends('layouts.storefront')
@section('content')
<section class="auth-shell container"><div class="auth-card">
    <p class="eyebrow">YOUR MARKETPLACE ACCOUNT</p>
    <h1>Verify your email</h1>
    <p class="muted">Request a verification email after signing in.</p>
    <form class="auth-form" data-auth-form="verify-email">
        
        <button class="button button-primary button-wide" type="submit">Send verification email</button>
        <p class="form-message" data-form-message role="status"></p>
    </form>
    <div class="auth-links"><a href="{{ route('storefront.auth',['page'=>'login']) }}">Back to account</a></div>
</div></section>
@endsection
