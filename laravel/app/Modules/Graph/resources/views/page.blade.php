@section('title', 'Graph')
@section('header', 'Knowledge graph')
@section('header-actions')
    @if (count($elements['nodes']) === 0)
        <span>No nodes yet</span>
    @else
        <span>{{ count($elements['nodes']) }} nodes · {{ count($elements['edges']) }} edges</span>
    @endif
@endsection

<div class="space-y-4">
    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-3 flex items-center gap-3">
        <input wire:model.live.debounce="projectId" placeholder="project_id (optional)"
            class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm">
        <input wire:model.live.debounce="type" placeholder="filter by type (optional)"
            class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm">
        <a href="/api/graph/elements" target="_blank" class="text-xs text-indigo-500 hover:underline ml-auto">JSON →</a>
    </div>

    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-2"
         x-data="cyGraph()"
         x-init="render(@js($elements))"
         wire:key="graph-{{ md5(json_encode($elements)) }}"
         style="height: 600px;">
    </div>

    @if (count($elements['nodes']) === 0)
        <p class="text-zinc-500 text-sm">
            POST nodes/edges to <code class="bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">/api/graph/nodes</code>
            and <code class="bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">/api/graph/edges</code> to populate.
        </p>
    @endif
</div>
