<x-admin-shell :title="$event?'Edit email template':'Add email template'">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.templates')">Save template</x-admin-form-actions>
    </x-slot:actions>
    <div class="my-4 grid max-w-3xl gap-4 rounded-xl bg-white p-5">
        <form class="flex flex-wrap items-end gap-3" action="{{ route('admin.templates.create') }}">
            <label>Event<select name="topic">@foreach($topics as $key=>$default)<option @selected($topic===$key)>{{ $key }}</option>@endforeach</select></label>
            <button>Load event</button>
        </form>
        <strong>{{ app(\App\Services\StorefrontContent::class)->settings()['brand_name'] ?? config('storefront.brand_name') }} / {{ $topic }} / {{ $role }}</strong>
        <p>Order details are added automatically. Save draft keeps the current live version. Enable the override before publishing with Save template.</p>
        @include('admin.notice-form',['editor'=>true])
        <h2>Recent revisions</h2>
        @foreach($history as $row)<p>#{{ $row->id }} &middot; {{ $row->created_at }} &middot; Staff #{{ $row->actor_id }} &middot; {{ $row->active?'Published':'Inactive' }}</p>@endforeach
    </div>
</x-admin-shell>
