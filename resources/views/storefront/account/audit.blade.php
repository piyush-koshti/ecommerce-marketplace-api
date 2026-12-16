@extends('layouts.storefront')
@section('title','Marketplace audit')
@section('content')
<section class="container page-shell">
    <h1>Marketplace audit</h1>
    <form data-audit class="flex flex-wrap gap-3 items-end">
        <label>Actor ID<input name="actor" min="1" type="number" class="block border p-2"></label>
        <label>Exact action<input name="action" maxlength="160" class="block border p-2"></label>
        <button class="button">Apply filters</button>
    </form>
    <div data-audit-results class="overflow-x-auto py-4" aria-live="polite">Loading audit…</div>
</section>
@endsection
