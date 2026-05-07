@section('title', 'Dashboard — '.ucfirst($tab))
@section('header', 'Dashboard')

<div class="space-y-6">
    <nav class="flex gap-2 border-b border-zinc-200 dark:border-zinc-800">
        @foreach (['health', 'llm', 'database', 'workers', 'events'] as $t)
            <a href="/dashboard/{{ $t }}"
               class="px-3 py-2 text-sm border-b-2 -mb-px {{ $tab === $t ? 'border-indigo-500 text-indigo-600 dark:text-indigo-300' : 'border-transparent hover:text-zinc-700 dark:hover:text-zinc-200 text-zinc-500' }}">
                {{ ucfirst($t) }}
            </a>
        @endforeach
    </nav>

    @if ($tab === 'health')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($health['checks'] as $name => $check)
                <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
                    <div class="flex items-center justify-between">
                        <div class="font-medium">{{ ucfirst($name) }}</div>
                        <div class="text-sm {{ ($check['ok'] ?? false) ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ ($check['ok'] ?? false) ? 'OK' : 'FAIL' }}
                        </div>
                    </div>
                    <pre class="mt-2 text-xs text-zinc-500 overflow-auto">{{ json_encode($check, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            @endforeach
        </div>
        <div class="text-xs text-zinc-400">Overall: <span class="font-mono">{{ $health['status'] }}</span></div>
    @endif

    @if ($tab === 'llm')
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><div class="text-zinc-500">Provider</div><div class="font-mono">{{ $llm['provider'] }}</div></div>
                <div><div class="text-zinc-500">Model</div><div class="font-mono">{{ $llm['model'] }}</div></div>
                <div><div class="text-zinc-500">Configured</div><div class="font-mono">{{ $llm['configured'] }}</div></div>
            </div>
        </div>
    @endif

    @if ($tab === 'database')
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-2">Schema</th>
                        <th class="px-4 py-2 text-right">Tables</th>
                        <th class="px-4 py-2 text-right">Rows</th>
                        <th class="px-4 py-2 text-right">Size</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($database['schemas'] as $name => $stat)
                        <tr>
                            <td class="px-4 py-2 font-mono">{{ $name }}</td>
                            <td class="px-4 py-2 text-right">{{ $stat['tables'] }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($stat['rows']) }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($stat['size_bytes'] / 1024, 1) }} KB</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-4 text-zinc-400 text-center">No schemas found (database may not be initialized).</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'workers')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($workers['configured'] as $pool => $concurrency)
                <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
                    <div class="flex items-center justify-between">
                        <div class="font-medium">{{ $pool }}</div>
                        <div class="text-xs text-zinc-400">target: {{ $concurrency }}</div>
                    </div>
                    @php $info = $workers['pools'][$pool] ?? ['pending' => 0, 'reserved' => 0, 'delayed' => 0]; @endphp
                    <div class="mt-2 grid grid-cols-3 gap-2 text-xs text-zinc-500">
                        <div><div>Pending</div><div class="font-mono text-zinc-800 dark:text-zinc-200">{{ $info['pending'] }}</div></div>
                        <div><div>Reserved</div><div class="font-mono text-zinc-800 dark:text-zinc-200">{{ $info['reserved'] }}</div></div>
                        <div><div>Delayed</div><div class="font-mono text-zinc-800 dark:text-zinc-200">{{ $info['delayed'] }}</div></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($tab === 'events')
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-2">Time</th>
                        <th class="px-4 py-2">Type</th>
                        <th class="px-4 py-2">Source</th>
                        <th class="px-4 py-2">Payload</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @forelse ($events as $event)
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs">{{ $event['created_at'] ?? '' }}</td>
                            <td class="px-4 py-2 font-mono text-xs">{{ $event['event_type'] }}</td>
                            <td class="px-4 py-2 text-xs">{{ $event['source'] }}</td>
                            <td class="px-4 py-2 text-xs text-zinc-500">{{ json_encode($event['payload'] ?? [], JSON_UNESCAPED_UNICODE) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-4 text-zinc-400 text-center">No events recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
