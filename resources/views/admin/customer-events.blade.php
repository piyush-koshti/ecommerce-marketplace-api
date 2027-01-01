    <x-admin-table label="Customer history" :headings="['Recorded','Order','Event','Status']">
    @forelse($events as $event)
        <tr><td>{{ $event->created_at }}</td><td>{{ $event->order_number }} <a class="block underline" href="{{ route('admin.orders.show',$event->order_id) }}">View order</a></td>
            <td>{{ $event->kind }}</td><td><x-admin-badge :state="$event->status" /></td></tr>
    @empty
        <tr><td colspan="4">No order activity.</td></tr>
    @endforelse
    </x-admin-table>
    <x-admin-pages :records="$events" />
