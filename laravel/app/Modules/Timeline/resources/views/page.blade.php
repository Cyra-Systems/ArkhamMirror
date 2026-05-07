@section('title', 'Timeline')
@section('header', 'Timeline')
@section('header-actions')
    <span>{{ count($events) }} event(s)</span>
@endsection

<div class="space-y-4">
    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-3 flex items-center gap-3">
        <input wire:model.live.debounce="projectId" placeholder="project_id (optional)"
            class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm">
        <input wire:model.live.debounce="category" placeholder="filter by category"
            class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm">
        <a href="/api/timeline" target="_blank" class="text-xs text-indigo-500 hover:underline ml-auto">JSON →</a>
    </div>

    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-3"
         x-data="d3Timeline()"
         x-init="render(@js($events))"
         wire:key="timeline-{{ md5(json_encode($events)) }}"
         style="height: 420px;">
    </div>

    @if (count($events) === 0)
        <p class="text-zinc-500 text-sm">
            POST events to <code class="bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">/api/timeline</code> to populate.
        </p>
    @endif

    @if (count($events) > 0)
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-2">Occurred</th>
                        <th class="px-4 py-2">Title</th>
                        <th class="px-4 py-2">Category</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($events as $e)
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs">{{ $e['occurred_at'] }}</td>
                            <td class="px-4 py-2">{{ $e['title'] }}</td>
                            <td class="px-4 py-2 text-xs"><span class="badge">{{ $e['category'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
