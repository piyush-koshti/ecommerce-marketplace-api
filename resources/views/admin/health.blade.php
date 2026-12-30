<x-admin-shell title="System health">
    <details class="mb-4 rounded-lg bg-white p-4">
        <summary>Configuration and reconciliation checks</summary>
        <ul>
            @foreach($checks as $label => $passed)
                <li>{{ $passed ? 'OK' : 'Check' }} / {{ $label }}</li>
            @endforeach
        </ul>
        <p>Planning targets only: 15 minutes of data loss and four hours for recovery. Host and off-site recovery evidence is pending.</p>
    </details>
    <section class="grid gap-4 sm:grid-cols-2">
        <div class="min-w-0 rounded-xl bg-white p-5">
            <h2 class="font-semibold">Application and database</h2>
            <p>Connected · {{ $migrations }} migrations applied</p>
            <p>Storage free · {{ $space === false ? 'Unavailable' : number_format($space / 1073741824, 1).' GiB' }}</p>
            <p>Private storage · {{ is_writable(Storage::disk('local')->path('')) ? 'Writable' : 'Check permissions' }}</p>
        </div>
        <div class="min-w-0 rounded-xl bg-white p-5">
            <h2 class="font-semibold">Queues and alerts</h2>
            <p>{{ $workerAge === null ? 'No recent worker completion recorded' : $workerAge.' seconds since last worker completion' }}</p>
            <p>Idle queues can have no recent completions. Verify worker supervision on the host.</p>
            <p>Database jobs {{ $queue }} · Failed jobs {{ $failed }}</p>
            <p>Notification failures or uncertain outcomes {{ $notices }}</p>
            @if($failed || $notices)<strong>Review failed work before retrying.</strong>@endif
            <p>Ready {{ $ready }} / Reserved {{ $jobs->reserved }} / Delayed {{ $jobs->delayed }}</p>
            @if($oldest !== null)
                <p>Oldest ready job has waited {{ number_format($oldest) }} seconds.</p>
            @endif
            <p>Scheduler heartbeat</p>
            @if($tickAge === null)
                <strong>No recent heartbeat recorded.</strong>
            @else
                <p>{{ number_format($tickAge) }} seconds since last tick</p>
                @if($tickAge > 180)
                    <strong>Check the scheduler and shared cache.</strong>
                @endif
            @endif
            <p>Ticks run every minute. Confirm worker execution separately on the host.</p>
        </div>
        <div class="min-w-0 rounded-xl bg-white p-5">
            <h2 class="font-semibold">Log severity counts</h2>
            <p>Most recent 256 KiB of the local Laravel log</p>
            <x-admin-table label="Level" :headings="['Level', 'Entries']">
        @forelse($levels as $level=>$count)
            <tr><td>
                    <p>{{ $level }}</p>
                </td><td>
                <p>{{ $count }}</p>
            </td></tr>
        @empty
            <tr><td colspan="2"><p>No matching entries or log unavailable.</p></td></tr>
        @endforelse
    </x-admin-table>
        </div>
        <div class="min-w-0 rounded-xl bg-white p-5">
            <h2 class="font-semibold">Backups</h2>
            <p>Schedule · {{ config('marketplace.backup.schedule_enabled') ? ($time ? 'Daily '.$time : config('marketplace.backup.cron')) : 'Disabled by deployment' }}</p>
            <a class="underline" href="{{ route('admin.settings') }}">Backup time</a>
            <p>Latest 20 local artifacts. File presence does not verify recovery.</p>
            <x-admin-table label="Backup" :headings="['Backup', 'Time and size']">
        @forelse($backups as $backup)
            <tr><td>
                    <p>{{ $backup['kind'] }}</p>
                </td><td>
                <p>{{ date('Y-m-d H:i',$backup['time']) }} · {{ number_format($backup['bytes']) }} bytes</p>
                    @if(!$backup['bytes'])
                        <strong>Empty backup. Investigate before recovery.</strong>
                    @endif
            </td></tr>
        @empty
            <tr><td colspan="2"><strong>No local backup artifacts found.</strong></td></tr>
        @endforelse
    </x-admin-table>
        </div>
    </section>
</x-admin-shell>