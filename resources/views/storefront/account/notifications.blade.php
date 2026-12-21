@extends('layouts.storefront')
@section('title','Notifications')
@section('content')
<section class="container page-shell" data-notice-center>
    <h1>Notifications</h1>
    <div class="grid gap-6 md:grid-cols-3">
        <form class="shopping-panel" hidden>
            <h2>Preferences</h2>
            <p>Essential order updates always appear in your inbox.</p>
            @foreach(['email'=>'Email','sms'=>'SMS','whatsapp'=>'WhatsApp','in_app'=>'Optional inbox updates','marketing'=>'Marketing consent'] as $key=>$label)
                <label class="block py-2"><input name="{{ $key }}" type="checkbox"> {{ $label }}</label>
            @endforeach
            <button class="button" type="submit">Save preferences</button>
            <button class="button" data-unsubscribe type="button">Unsubscribe from marketing</button>
            <p role="status"></p>
        </form>
        <div class="min-w-0 md:col-span-2" data-inbox aria-live="polite">Loading messages…</div>
    </div>
</section>
@endsection
