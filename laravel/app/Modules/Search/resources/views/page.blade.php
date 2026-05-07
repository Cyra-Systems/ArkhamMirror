@section('title', 'Search')
@section('header', 'Search')

<div class="space-y-6">
    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
        <div class="flex gap-2">
            <input wire:model="q" wire:keydown.enter="go" placeholder="Search…"
                class="flex-1 rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2 text-sm">
            <select wire:model="mode" class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2 text-sm">
                <option value="semantic">Semantic</option>
                <option value="fulltext">Full-text</option>
                <option value="rag">RAG (LLM)</option>
            </select>
            <button wire:click="go" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-1.5 rounded-md text-sm">Go</button>
        </div>
        <div wire:loading wire:target="go" class="text-xs text-zinc-400 mt-2">Searching…</div>
    </div>

    @if ($answer !== null)
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
            <div class="text-zinc-500 text-xs uppercase tracking-wider mb-2">Answer</div>
            <div class="prose prose-sm max-w-none dark:prose-invert">{!! nl2br(e($answer)) !!}</div>
            @if ($sources)
                <div class="mt-3 space-y-1 text-xs text-zinc-500">
                    @foreach ($sources as $src)
                        <div>[{{ $src['index'] }}] {{ $src['snippet'] }}</div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if ($results)
        <div class="space-y-2">
            @foreach ($results as $r)
                <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
                    <div class="flex items-center justify-between text-xs text-zinc-400">
                        <span>{{ $r['document_id'] ?? $r['chunk_id'] ?? '' }}</span>
                        <span class="font-mono">score: {{ number_format($r['score'] ?? $r['rank'] ?? 0, 3) }}</span>
                    </div>
                    <div class="mt-1 text-sm">{{ $r['snippet'] ?? $r['text'] ?? '' }}</div>
                </div>
            @endforeach
        </div>
    @endif
</div>
