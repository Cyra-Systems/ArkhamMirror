@section('title', 'ACH — '.$matrix->name)
@section('header', $matrix->name)
@section('header-actions')
    <button wire:click="calculate" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-md text-xs">Calculate scores</button>
@endsection

<div class="space-y-6">
    <div class="text-sm text-zinc-500"><span class="font-medium text-zinc-700 dark:text-zinc-200">Q:</span> {{ $matrix->question }}</div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
            <div class="font-medium mb-2">Add hypothesis</div>
            <div class="flex gap-2">
                <input wire:model="newHypothesis" placeholder="Hypothesis title"
                    class="flex-1 rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm"
                    wire:keydown.enter="addHypothesis">
                <button wire:click="addHypothesis" class="bg-zinc-700 hover:bg-zinc-800 text-white px-3 rounded-md text-sm">Add</button>
            </div>
        </div>
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
            <div class="font-medium mb-2">Add evidence</div>
            <div class="flex gap-2">
                <input wire:model="newEvidence" placeholder="Evidence description"
                    class="flex-1 rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm"
                    wire:keydown.enter="addEvidence">
                <button wire:click="addEvidence" class="bg-zinc-700 hover:bg-zinc-800 text-white px-3 rounded-md text-sm">Add</button>
            </div>
        </div>
    </div>

    @if ($matrix->hypotheses->isEmpty() || $matrix->evidence->isEmpty())
        <div class="text-sm text-zinc-500 text-center py-6 rounded-lg bg-zinc-50 dark:bg-zinc-900">
            Add at least one hypothesis and one piece of evidence to begin rating.
        </div>
    @else
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-3 py-2 text-left text-zinc-500 font-normal">Evidence ↓ / Hypotheses →</th>
                        @foreach ($matrix->hypotheses->sortBy('column_index') as $h)
                            <th class="px-3 py-2 text-center font-medium">{{ $h->title }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($matrix->evidence->sortBy('row_index') as $e)
                        <tr>
                            <td class="px-3 py-2 max-w-xs">{{ $e->description }}</td>
                            @foreach ($matrix->hypotheses->sortBy('column_index') as $h)
                                @php $current = $ratingsByCell[$h->id.'|'.$e->id] ?? null; @endphp
                                <td class="px-3 py-2 text-center">
                                    <select wire:change="setRating('{{ $h->id }}', '{{ $e->id }}', $event.target.value)"
                                        class="rounded border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-xs px-1 py-0.5">
                                        <option value="">—</option>
                                        @foreach ($ratingOptions as $opt)
                                            <option value="{{ $opt }}" @if (($current?->value ?? null) === $opt) selected @endif>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($scores)
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
            <div class="px-4 py-2 bg-zinc-50 dark:bg-zinc-900 font-medium text-sm">Scores</div>
            <table class="w-full text-sm">
                <thead class="text-left text-zinc-500">
                    <tr>
                        <th class="px-4 py-2">Rank</th>
                        <th class="px-4 py-2">Hypothesis</th>
                        <th class="px-4 py-2 text-right">Inconsistencies</th>
                        <th class="px-4 py-2 text-right">Weighted</th>
                        <th class="px-4 py-2 text-right">Normalized</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($scores as $s)
                        @php $h = $matrix->hypotheses->firstWhere('id', $s['hypothesis_id']); @endphp
                        <tr>
                            <td class="px-4 py-2 font-mono">{{ $s['rank'] }}</td>
                            <td class="px-4 py-2">{{ $h?->title ?? $s['hypothesis_id'] }}</td>
                            <td class="px-4 py-2 text-right">{{ $s['inconsistency_count'] }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ number_format($s['weighted_score'], 2) }}</td>
                            <td class="px-4 py-2 text-right font-mono">{{ number_format($s['normalized_score'], 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
