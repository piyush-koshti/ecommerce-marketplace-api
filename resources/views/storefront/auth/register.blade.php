@extends('layouts.storefront')
@section('content')
<section class="auth-shell container"><div class="auth-card">
    <p class="eyebrow">YOUR MARKETPLACE ACCOUNT</p>
    <h1>Create your account</h1>
    <p class="muted">Join the marketplace and discover great finds.</p>
    <form class="auth-form" data-auth-form="register">
        
<label>Full name<input name="name" required maxlength="255" autocomplete="name"></label>
<label>Email address<input name="email" type="email" required autocomplete="email"></label>
<label>Mobile number<input name="mobile" inputmode="numeric" pattern="[6-9][0-9]{9}" minlength="10" maxlength="10" required placeholder="10-digit Indian mobile"></label>
<label>Password<input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
<label>Confirm password<input name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></label>

        <button class="button button-primary button-wide" type="submit">Create account</button>
        <p class="form-message" data-form-message role="status"></p>
    </form>
    <div class="auth-links">Already registered? <a href="{{ route('storefront.auth',['page'=>'login']) }}">Sign in</a></div>
</div></section>
@endsection
