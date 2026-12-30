<x-admin-shell title="Campaign drafts">
    <p>Drafts pin an email version. Tests use sample values and an in-memory mailbox. Delivery and automatic reminders are disabled.</p>
    <p>In-memory provider: {{ $providerReady ? 'configured for test addresses' : 'configuration blocked' }}. External submissions disabled.</p>
    @foreach(['marketing','abandoned_cart'] as $topic)
        <a class="mr-4 underline" href="{{ route('admin.notices',['topic'=>$topic]) }}">Edit {{ str($topic)->headline() }} template</a>
    @endforeach
    @if(request()->routeIs('admin.campaigns.create'))
    @if($templates->isNotEmpty())
        <x-slot:actions>
            <x-admin-form-actions :cancel="route('admin.campaigns')">Save draft</x-admin-form-actions>
        </x-slot:actions>
        <form id="management-form" method="post" action="{{ route('admin.campaigns.save') }}" class="my-4 grid gap-4 rounded bg-white p-4">
            @csrf
            <label>Campaign name<input required name="name" value="{{ old('name') }}" maxlength="100"></label>
            <label>Template version<select required name="template_id" class="block w-full rounded border p-2">
                @foreach($templates as $template)
                    <option value="{{ $template->id }}" @selected(old('template_id') == $template->id)>{{ $template->template_name }} #{{ $template->id }}</option>
                @endforeach
            </select></label>
            <label>Target group<select name="group_id" class="block w-full rounded border p-2">
                <option value="">All eligible subscribers</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}" @selected(old('group_id') == $group->id)>{{ $group->name }}</option>
                @endforeach
            </select></label>
            <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
        </form>
    @else
        <a class="underline" href="{{ route('admin.campaigns') }}">Cancel and return to drafts</a>
        <p>Save a marketing or abandoned cart template with a name and subject first.</p>
    @endif
    @else
    <x-admin-filters>
        <x-slot:create>
            @if($templates->isNotEmpty())
            <a class="primary" href="{{ route('admin.campaigns.create') }}"><x-admin-icon name="plus" /> Add New campaign draft</a>
            @else
            <p>Save a marketing or abandoned cart template with a name and subject first.</p>
            @endif
        </x-slot:create>
    <form class="my-4 grid gap-3 sm:grid-cols-2">
        <x-admin-size :chronological="true" :reset="true" />
        <h2 class="col-span-full font-semibold">Simulation results by draft</h2>
        <p class="col-span-full">Dates filter simulation creation in {{ config('app.timezone') }}. Counts show current outcomes, including suppressed tests. They do not measure provider delivery.</p>
        <label>Draft target group<select class="block w-full" name="group">
            <option value="">All drafts</option>
            @foreach($groups as $group)
                <option value="{{ $group->id }}" @selected(request('group') == $group->id)>{{ $group->name }}</option>
            @endforeach
        </select></label>
        <label>Simulations from<input type="date" name="from" value="{{ request('from') }}"></label>
        <label>Simulations through<input type="date" name="until" value="{{ request('until') }}"></label>
        <button>Filter simulations</button>
    </form>
    </x-admin-filters>
    <x-admin-table label="Campaign" :headings="['Campaign', 'Message', 'Results', 'Actions']">
        @forelse($campaigns as $row)
            <tr><td>
            <h2>{{ $row->name }} / {{ $row->audience ?? 'All eligible subscribers' }} / Version #{{ $row->template_id }}</h2>
                @unless($row->archived_at)
                    @if($row->group_id && !$groups->contains('id', $row->group_id))
                        <p>Target group inactive. No audience available.</p>
                    @else
                        <a class="underline" href="{{ route('admin.marketing', ['group' => $row->group_id, 'inactive_before' => $row->topic === 'abandoned_cart' ? substr($row->created_at, 0, 10) : null]) }}">Review potential subscribers</a>
                        @if($row->topic === 'abandoned_cart')
                            <p>Simulations require 24 hours of inactivity and no open checkout. Each cart can receive one reminder. Customers can receive one cart reminder every seven days. We check eligibility again at processing time.</p>
                        @endif
                    @endif
                @endunless
                </td><td>
                <p>{{ strtr($row->subject,$samples) }}</p>
                <p>{{ strtr($row->body,$samples) }}</p>
                @foreach($events->get($row->id, []) as $event)
                    <p>Simulated provider / {{ str_replace('_', ' ', $event->outcome) }} ({{ $event->total }})</p>
                @endforeach
                </td><td>
                @forelse($results->get($row->id, []) as $result)
                    <p>{{ $result->status === 'simulated' ? 'Captured in memory' : 'Simulation '.$result->status }} ({{ $result->total }})</p>
                    @if($result->status === 'scheduled')
                        <p>Earliest scheduled test {{ $result->earliest }} {{ config('app.timezone') }}</p>
                    @elseif($result->status === 'review')
                        <p>Uncertain outcome. Review before any further action.</p>
                        @foreach($reviews->get($row->id, []) as $delivery)
                            <form class="my-2 grid gap-2" action="{{ route('admin.campaigns.reconcile', $delivery->id) }}" method="post">
                                @csrf
                                <label>Current password for simulation #{{ $delivery->id }}<input type="password" required name="current_password" autocomplete="current-password"></label>
                                <button>Check capture receipt</button>
                            </form>
                        @endforeach
                    @endif
                    <p>Worker attempts for {{ $result->status }} records: {{ $result->attempts }}</p>
                @empty
                    <p>No simulations for these dates.</p>
                @endforelse
                </td><td>
                @if($row->archived_at)
                    <p>Archived {{ $row->archived_at }}</p>
                @else
                    <details class="admin-more">
                        <summary>More actions</summary>
                    <form method="post" action="{{ route('admin.campaigns.save',$row->id) }}" class="grid gap-2">
                        @csrf
                        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                        <button name="mode" value="preview">Test in memory</button>
                        <label>Eligible customer ID for queue test<input type="number" min="1" name="customer_id"></label>
                        <p>One simulation per customer and draft. Consent is checked again by the worker. Only synthetic content and addresses are used.</p>
                        <label>Optional simulation time ({{ config('app.timezone') }})<input type="datetime-local" name="available_at"></label>
                        <p>Confirm to approve this recipient and saved revision for an in-memory test. Scheduled tests run on the next five-minute recovery cycle after the selected time.</p>
                        <button name="mode" value="queue">Queue simulation</button>
                        <button name="mode" value="archive">Archive draft</button>
                    </form>
                    </details>
                @endif
            </td></tr>
        @empty
            <tr><td colspan="4"><p>No campaign drafts.</p></td></tr>
        @endforelse
    </x-admin-table>
    <x-admin-pages :records="$campaigns" />
    @endif
</x-admin-shell>
