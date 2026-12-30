<x-admin-shell title="Support">
    <x-admin-filters>
    <form class="grid gap-3 sm:grid-cols-3">
        <x-admin-size :chronological="true" :reset="true" />
        @foreach(['category'=>$categories,'status'=>['open','resolved'],'priority'=>$priorities] as $field=>$values)
            <label>{{ ucfirst($field) }}<select name="{{ $field }}">
                <option value="">All</option>
                @foreach($values as $value)
                    <option @selected(request($field)===$value)>{{ $value }}</option>
                @endforeach
            </select></label>
        @endforeach
        @foreach(['customer_id','order_id','agent_id'] as $field)
            <label>{{ str($field)->headline() }}<input type="number" min="1" name="{{ $field }}" value="{{ request($field) }}"></label>
        @endforeach
        <button>Filter tickets</button>
    </form>
    </x-admin-filters>
    <x-admin-table label="Ticket" :headings="['Ticket', 'Status', 'Customer and order', 'Actions and messages']">
        @forelse($tickets as $ticket)
            <tr><td>
            <h2 class="font-semibold">#{{ $ticket->id }} · {{ $ticket->subject }}</h2>
                </td><td>
                <p>{{ $ticket->category }} · <span class="admin-badge" data-state="{{ $ticket->status }}">{{ $ticket->status }}</span> · {{ $ticket->priority }} · Agent {{ $ticket->agent_id ?? 'unassigned' }}</p>
                </td><td>
                <p>Customer #{{ $ticket->customer_id }} · Order {{ $ticket->order_id ?? 'none' }}</p>
                </td><td>
                @if(!$messages)
                    <a class="underline" href="{{ route('admin.support',['ticket'=>$ticket->id]) }}" data-action-icon="view"><x-admin-icon name="view" />Open conversation</a>
                @else
                    @if(auth()->user()->hasAdminPermission('support.manage') && auth()->id() !== $ticket->customer_id)
                        <form method="post" action="{{ route('admin.support.review',$ticket->id) }}" class="grid gap-3">
                            @csrf
                            <input type="hidden" name="version" value="{{ $ticket->version }}">
                            <label for="ticket-action">Action</label>
                            <select id="ticket-action" name="kind" required>
                                <option value="">Choose</option>
                                <option value="note">Private note</option>
                                <option value="assign">Assign agent privately</option>
                                <option value="priority">Change priority privately</option>
                                @if($ticket->status==='open')
                                    <option value="reply">Reply to customer</option>
                                    <option value="resolved">Resolve with customer message</option>
                                @else
                                    <option value="reopened">Reopen with customer message</option>
                                @endif
                            </select>
                            <label>Agent ID for assignment<input type="number" min="1" name="agent_id"></label>
                            <label>New priority<select name="priority">
                                <option value="">Unchanged</option>
                                @foreach($priorities as $priority)<option>{{ $priority }}</option>@endforeach
                            </select></label>
                            <label>Message or private reason<textarea name="body" required maxlength="4000"></textarea></label>
                            <button>Record action</button>
                        </form>
                    @endif
                    @foreach($messages as $message)
                        <p class="border-t pt-3">{{ $message->created_at }} · #{{ $message->author_id }} · {{ $message->kind }}
                            @if(in_array($message->kind,['note','assign','priority'],true))<strong>Private</strong>@endif
                        </p>
                        <p class="whitespace-pre-wrap">{{ $message->body }}</p>
                    @endforeach
                    <x-admin-pages :records="$messages" />
                @endif
            </td></tr>
        @empty
            <tr><td colspan="4"><p>No matching tickets.</p></td></tr>
        @endforelse
    </x-admin-table>
    <x-admin-pages :records="$tickets" />
</x-admin-shell>
