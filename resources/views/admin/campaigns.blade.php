<x-admin-shell title="Campaign drafts">
    <p>Drafts pin an email version. Tests use sample values and an in-memory mailbox. Delivery and automatic reminders are disabled.</p>
    @foreach(['marketing','abandoned_cart'] as $topic)
        <a class="mr-4 underline" href="{{ route('admin.notices',['topic'=>$topic]) }}">Edit {{ str($topic)->headline() }} template</a>
    @endforeach
    @if($templates->isNotEmpty())
        <form method="post" action="{{ route('admin.campaigns.save') }}" class="my-4 grid gap-4 rounded bg-white p-4">
            @csrf
            <label>Campaign name<input required name="name" maxlength="100"></label>
            <label>Template version<select required name="template_id" class="block w-full rounded border p-2">
                @foreach($templates as $template)
                    <option value="{{ $template->id }}">{{ $template->template_name }} #{{ $template->id }}</option>
                @endforeach
            </select></label>
            <label>Target group<select name="group_id" class="block w-full rounded border p-2">
                <option value="">All eligible subscribers</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                @endforeach
            </select></label>
            <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
            <button>Save draft</button>
        </form>
    @else
        <p>Save a marketing or abandoned cart template with a name and subject first.</p>
    @endif
    @forelse($campaigns as $row)
        <article class="my-4 rounded bg-white p-4 wrap-anywhere">
            <h2>{{ $row->name }} / {{ $row->audience ?? 'All eligible subscribers' }} / Version #{{ $row->template_id }}</h2>
            @unless($row->archived_at)
                @if($row->group_id && !$groups->contains('id', $row->group_id))
                    <p>Target group inactive. No audience available.</p>
                @else
                    <a class="underline" href="{{ route('admin.marketing', ['group' => $row->group_id]) }}">Review current eligible subscribers</a>
                    @if($row->topic === 'abandoned_cart')
                        <p>Select a cart inactivity cutoff in the report to narrow the audience.</p>
                    @endif
                @endif
            @endunless
            <p>{{ strtr($row->subject,$samples) }}</p>
            <p>{{ strtr($row->body,$samples) }}</p>
            @foreach($results->get($row->id, []) as $result)
                <p>{{ $result->status === 'simulated' ? 'Captured in memory' : 'Simulation '.$result->status }} ({{ $result->total }})</p>
            @endforeach
            @if($row->archived_at)
                <p>Archived {{ $row->archived_at }}</p>
            @else
                <form method="post" action="{{ route('admin.campaigns.save',$row->id) }}" class="grid gap-2">
                    @csrf
                    <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                    <button name="mode" value="preview">Test in memory</button>
                    <label>Eligible customer ID for queue test<input type="number" min="1" name="customer_id"></label>
                    <p>One simulation per customer and draft. Consent is checked again by the worker. Only synthetic content and addresses are used.</p>
                    <button name="mode" value="queue">Queue simulation</button>
                    <button name="mode" value="archive">Archive draft</button>
                </form>
            @endif
        </article>
    @empty
        <p>No campaign drafts.</p>
    @endforelse
    {{ $campaigns->links() }}
</x-admin-shell>
