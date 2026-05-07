@section('title', $manifest['navigation']['label'] ?? $shard)
@section('header', $manifest['navigation']['label'] ?? $shard)

<div class="space-y-6">
    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
        <div class="text-sm text-zinc-500">Description</div>
        <div class="mt-1">{{ $manifest['description'] ?? '—' }}</div>
        <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
            <div><span class="text-zinc-500">Version</span> <span class="font-mono">{{ $manifest['version'] ?? '?' }}</span></div>
            <div><span class="text-zinc-500">API prefix</span> <code class="font-mono">{{ $manifest['api_prefix'] ?? "/api/$shard" }}</code></div>
        </div>
    </div>

    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
        <div class="font-medium mb-2">API endpoints</div>
        <ul class="text-sm text-zinc-600 dark:text-zinc-300 space-y-1 font-mono">
            <li>GET <a class="text-indigo-500 hover:underline" href="/api/{{ $shard }}/health">/api/{{ $shard }}/health</a></li>
            <li>GET <a class="text-indigo-500 hover:underline" href="/api/{{ $shard }}/count">/api/{{ $shard }}/count</a></li>
            <li>GET <a class="text-indigo-500 hover:underline" href="/api/{{ $shard }}/">/api/{{ $shard }}/</a> (when applicable)</li>
        </ul>
    </div>

    @if (!empty($manifest['events']['publishes']) || !empty($manifest['events']['subscribes']))
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
            <div class="font-medium mb-2">Events</div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <div class="text-zinc-500 mb-1">Publishes</div>
                    @foreach ($manifest['events']['publishes'] ?? [] as $e)
                        <div class="font-mono text-xs">{{ $e }}</div>
                    @endforeach
                </div>
                <div>
                    <div class="text-zinc-500 mb-1">Subscribes</div>
                    @foreach ($manifest['events']['subscribes'] ?? [] as $e)
                        <div class="font-mono text-xs">{{ $e }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <details class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
        <summary class="cursor-pointer font-medium">Manifest</summary>
        <pre class="mt-3 text-xs text-zinc-500 overflow-auto">{{ json_encode($manifest, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
    </details>
</div>
