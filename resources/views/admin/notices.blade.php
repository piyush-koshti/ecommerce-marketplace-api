<x-admin-shell title="Notifications">
    <form class="grid gap-3 sm:grid-cols-2">
        <label>Event<select name="topic">
            @foreach(array_keys($topics) as $event)<option @selected($event===$topic)>{{ $event }}</option>@endforeach
        </select></label>
        <label>Channel<select name="channel">
            @foreach($channels as $name)<option @selected($name===$channel)>{{ $name }}</option>@endforeach
        </select></label>
        <label>Delivery status<input name="status" value="{{ request('status') }}"></label>
        <button>Load settings</button>
    </form>
    <section class="my-5 grid gap-4 rounded-xl bg-white p-5 [overflow-wrap:anywhere]">
        <h2 class="font-semibold">{{ ucfirst($topic) }} · {{ $channel }}</h2>
        @if($draft)
            <p>Draft email preview only. Saving keeps a version for review. Account security and delivery workflows stay unchanged.</p>
        @endif
        <p>Configured default and supported variables</p>
        <p>{{ $topics[$topic] }}</p>
        <form method="post" action="{{ route('admin.notices.save') }}" class="grid gap-3">
            @csrf
            <input type="hidden" name="topic" value="{{ $topic }}">
            <input type="hidden" name="channel" value="{{ $channel }}">
            <input type="hidden" name="revision" value="{{ $current?->id ?? 0 }}">
            @if($channel==='email')
                <p>These email fields are for draft review and in-memory tests only.</p>
                <label>Template name<input name="template_name" maxlength="100" value="{{ $current?->template_name }}"></label>
                <label>Email subject<input name="subject" maxlength="160" value="{{ $current?->subject }}"></label>
                <label>Optional HTML using p, strong, em or br without attributes<textarea name="html_body" maxlength="3000">{{ $current?->html_body }}</textarea></label>
            @endif
            <label>Template<textarea name="body" data-template-body="{{ json_encode($samples) }}" required maxlength="500">{{ old('body',$body) }}</textarea></label>
            <p>Example preview</p>
            <output data-template-preview>{{ $preview }}</output>
            @if($draft)
                <input type="hidden" name="active" value="0">
            @else
            <label>Use override<select name="active">
                <option value="0">No, use configured default</option>
                <option value="1" @selected($current?->active)>Yes, for future messages</option>
            </select></label>
            @endif
            <label>Current password<input required type="password" autocomplete="current-password" name="current_password"></label>
            <button>Save template</button>
        </form>
        <details>
            <summary>Version history</summary>
            @forelse($history as $entry)
                <p>{{ $entry->created_at }} · #{{ $entry->actor_id }} · {{ $entry->active?'Override':'Default' }} · {{ $entry->body }}</p>
            @empty
                <p>No overrides recorded.</p>
            @endforelse
            {{ $history->links() }}
        </details>
    </section>
    <h2 class="font-semibold">All {{ $channel }} deliveries across events</h2>
    @forelse($deliveries as $delivery)
        <p>#{{ $delivery->id }} · {{ $delivery->updated_at }} · {{ $delivery->status }} · Attempts {{ $delivery->attempts }}</p>
        @if($channel==='in_app' && $delivery->status==='failed')
            <form method="post" action="{{ route('admin.notices.retry',$delivery->id) }}">
                @csrf
                <label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
                <button>Retry in-app delivery #{{ $delivery->id }}</button>
            </form>
        @endif
    @empty
        <p>No matching deliveries.</p>
    @endforelse
    {{ $deliveries->links() }}
</x-admin-shell>
