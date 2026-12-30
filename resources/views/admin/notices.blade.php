<x-admin-shell title="Notifications">
    <x-slot:actions>
        <x-admin-form-actions :cancel="route('admin.notices',['topic'=>$topic,'channel'=>$channel])">Save template</x-admin-form-actions>
    </x-slot:actions>
    <x-admin-filters>
    <form class="grid gap-3 sm:grid-cols-2">
        <x-admin-size :chronological="true" :reset="true" />
        <label>Event<select name="topic">
            @foreach(array_keys($topics) as $event)<option @selected($event===$topic)>{{ $event }}</option>@endforeach
        </select></label>
        <label>Channel<select name="channel">
            @foreach($channels as $name)<option @selected($name===$channel)>{{ $name }}</option>@endforeach
        </select></label>
        <label>Delivery status<input name="status" value="{{ request('status') }}"></label>
        <label><input type="checkbox" name="event_only" value="1" @checked($eventOnly)> Only this event family (marketing shows simulations)</label>
        <button>Load settings</button>
    </form>
    </x-admin-filters>
    <section class="my-5 grid gap-4 rounded-xl bg-white p-5 [overflow-wrap:anywhere]">
        <h2 class="font-semibold">{{ ucfirst($topic) }} · {{ $channel }}</h2>
        @if(isset(\App\Services\NoticeEmail::SECURITY[$topic]))
            <p>Use :link once with spaces around it in each body. The system adds expiry details. Disabling restores the standard security email.</p>
        @elseif($emailOnly)
            <p>Save a draft or enable email for future events. Only verified recipients with email enabled are eligible. Registration runs on first email verification.</p>
        @elseif($draft)
            <p>Draft email preview only. Saving keeps a version for review. Account security and delivery workflows stay unchanged.</p>
        @elseif($family !== $topic)
            <p>When disabled, this event uses the active {{ $family }} template or its configured default. Delivery history groups all {{ $family }} events.</p>
        @endif
        @include('admin.notice-form',['editor'=>true])
        @if($channel === 'email' && $current)
            <form method="post" action="{{ route('admin.notices.preview', $current->id) }}" class="grid gap-3">
                @csrf
                <p>Test saved revision #{{ $current->id }} with sample values. Unsaved edits are excluded. No external email is sent.</p>
                <label>Password for email test<input type="password" name="current_password" required autocomplete="current-password"></label>
                <button>Test saved email in memory</button>
            </form>
        @endif
        <details>
            <summary>Version history</summary>
            <x-admin-table label="Revision" :headings="['Revision', 'Changes']">
        @forelse($history as $entry)
            <tr><td>
                    <p>{{ $entry->created_at }}</p>
                </td><td>
                <p>#{{ $entry->actor_id }} · {{ $entry->active?'Override':'Default' }} · {{ $entry->body }}</p>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No overrides recorded.</p></td></tr>
        @endforelse
    </x-admin-table>
            <x-admin-pages :records="$history" />
        </details>
    </section>
    <h2 class="font-semibold">{{ $eventOnly ? ($topic === 'marketing' ? 'Marketing simulations' : ucfirst($family).' deliveries via '.$channel) : 'All '.$channel.' deliveries across events' }}</h2>
    <p>Totals before status filtering</p>
    <ul class="flex flex-wrap gap-3">
        @foreach($outcomes as $state=>$total)
            <li>{{ ucfirst($state) }} ({{ $total }})</li>
        @endforeach
    </ul>
    @if(isset($outcomes['review']))
        <p>Check uncertain submissions with the provider before taking any action. Automatic replay is disabled.</p>
    @endif
    <x-admin-table label="Delivery" :headings="['Delivery', 'Actions']">
        @forelse($deliveries as $delivery)
            <tr><td>
            <p>#{{ $delivery->id }} · {{ $delivery->updated_at }} · <span class="admin-badge" data-state="{{ $delivery->status }}">{{ $delivery->status }}</span> · Attempts {{ $delivery->attempts }}</p>
                </td><td>
            @if($channel==='in_app' && $delivery->status==='failed')
                <form method="post" action="{{ route('admin.notices.retry',$delivery->id) }}">
                    @csrf
                    <label>Current password<input required type="password" name="current_password" autocomplete="current-password"></label>
                    <button>Retry in-app delivery #{{ $delivery->id }}</button>
                </form>
            @endif
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No matching deliveries.</p></td></tr>
        @endforelse
    </x-admin-table>
    <x-admin-pages :records="$deliveries" />
</x-admin-shell>
