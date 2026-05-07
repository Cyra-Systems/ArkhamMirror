@section('title', 'Home')
@section('header', 'Home')

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-xl bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
            <div class="text-sm text-zinc-500">Shards loaded</div>
            <div class="mt-2 text-3xl font-semibold">{{ $shards->flatten(1)->count() }}</div>
            <div class="mt-1 text-xs text-zinc-400">Frame v{{ $frame_version }}</div>
        </div>
        <div class="rounded-xl bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
            <div class="text-sm text-zinc-500">Documents</div>
            <div class="mt-2 text-3xl font-semibold">{{ $doc_count }}</div>
            <div class="mt-1 text-xs text-zinc-400">across all projects</div>
        </div>
        <div class="rounded-xl bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
            <div class="text-sm text-zinc-500">Status</div>
            <div class="mt-2 text-3xl font-semibold text-emerald-600">OK</div>
            <a href="/api/health" class="mt-1 text-xs text-indigo-500 hover:underline">/api/health</a>
        </div>
    </div>

    @foreach (['System', 'Data', 'Search', 'Analysis', 'Visualize', 'Export'] as $category)
        @if ($shards->has($category))
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-zinc-500 mb-2">{{ $category }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($shards[$category]->sortBy(fn($m) => $m['navigation']['order'] ?? 99) as $m)
                        <a href="{{ $m['navigation']['route'] ?? '/'.$m['name'] }}"
                           class="block rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4 hover:border-indigo-400 dark:hover:border-indigo-500 transition">
                            <div class="font-medium">{{ $m['navigation']['label'] ?? $m['name'] }}</div>
                            <div class="mt-1 text-xs text-zinc-500">{{ $m['description'] ?? '' }}</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</div>
