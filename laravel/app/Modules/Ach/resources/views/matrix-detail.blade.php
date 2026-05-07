@section('title', 'ACH — '.$matrix->name)
@section('header', $matrix->name)
@section('header-actions')
    <div class="flex items-center gap-2">
        <a href="/api/ach/matrices/{{ $matrix->id }}/report.pdf" target="_blank"
           class="text-xs px-3 py-1.5 rounded-md bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700">
            Download PDF
        </a>
        <button wire:click="calculate" class="text-xs px-3 py-1.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white">Calculate scores</button>
    </div>
@endsection

<div class="space-y-6">
    <div class="text-sm text-zinc-500">
        <span class="font-medium text-zinc-700 dark:text-zinc-200">Q:</span> {{ $matrix->question }}
    </div>

    @if ($error)
        <div class="rounded-md bg-rose-50 text-rose-700 px-3 py-2 text-sm">{{ $error }}</div>
    @endif

    <nav class="flex gap-2 border-b border-zinc-200 dark:border-zinc-800">
        @foreach (['matrix' => 'Matrix', 'scores' => 'Scores', 'diagnosticity' => 'Diagnosticity', 'sensitivity' => 'Sensitivity', 'ai' => 'AI assist'] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                    class="px-3 py-2 text-sm border-b-2 -mb-px {{ $tab === $key ? 'border-indigo-500 text-indigo-600 dark:text-indigo-300' : 'border-transparent hover:text-zinc-700 dark:hover:text-zinc-200 text-zinc-500' }}">
                {{ $label }}
            </button>
        @endforeach
    </nav>

    @if ($tab === 'matrix')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
                <div class="font-medium mb-2">Add hypothesis</div>
                <div class="flex gap-2">
                    <input wire:model="newHypothesis" placeholder="Hypothesis title" class="input flex-1" wire:keydown.enter="addHypothesis">
                    <button wire:click="addHypothesis" class="btn-secondary">Add</button>
                </div>
            </div>
            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
                <div class="font-medium mb-2">Add evidence</div>
                <div class="flex gap-2">
                    <input wire:model="newEvidence" placeholder="Evidence description" class="input flex-1" wire:keydown.enter="addEvidence">
                    <button wire:click="addEvidence" class="btn-secondary">Add</button>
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
    @endif

    @if ($tab === 'scores')
        @if (! $scores)
            <button wire:click="calculate" class="btn-primary">Calculate scores</button>
        @else
            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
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
                            <tr class="{{ $s['rank'] === 1 ? 'bg-emerald-50 dark:bg-emerald-900/20' : '' }}">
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
    @endif

    @if ($tab === 'diagnosticity')
        <div class="flex items-center justify-between">
            <h3 class="font-medium">Diagnosticity (variance across hypotheses)</h3>
            <button wire:click="calculateDiagnosticity" class="btn-secondary text-xs">Refresh</button>
        </div>
        @if (! $diagnosticity)
            <p class="text-sm text-zinc-500">Click <em>Refresh</em> to compute.</p>
        @else
            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
                        <tr><th class="px-4 py-2">Evidence</th><th class="px-4 py-2 text-right">Diagnosticity</th><th class="px-4 py-2 text-right">N hypotheses</th></tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach ($diagnosticity as $row)
                            <tr>
                                <td class="px-4 py-2">{{ $row['description'] }}</td>
                                <td class="px-4 py-2 text-right font-mono">{{ number_format($row['diagnosticity'], 3) }}</td>
                                <td class="px-4 py-2 text-right">{{ $row['n_hypotheses'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

    @if ($tab === 'sensitivity')
        <div class="flex items-center justify-between">
            <h3 class="font-medium">Sensitivity (rank churn when evidence is removed)</h3>
            <button wire:click="calculateSensitivity" class="btn-secondary text-xs">Refresh</button>
        </div>
        @if (! $sensitivity)
            <p class="text-sm text-zinc-500">Click <em>Refresh</em> to compute.</p>
        @else
            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
                        <tr><th class="px-4 py-2">Evidence</th><th class="px-4 py-2 text-right">Rank churn</th><th class="px-4 py-2 text-center">Leading change</th></tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach ($sensitivity as $row)
                            <tr>
                                <td class="px-4 py-2">{{ $row['description'] }}</td>
                                <td class="px-4 py-2 text-right font-mono">{{ $row['rank_churn'] }}</td>
                                <td class="px-4 py-2 text-center">{{ $row['leading_change'] ? '✓' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

    @if ($tab === 'ai')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
                <div class="flex items-center justify-between mb-2">
                    <div class="font-medium">Devil's advocate</div>
                    <button wire:click="devilsAdvocate" wire:loading.attr="disabled" class="btn-primary text-xs">Critique</button>
                </div>
                <div wire:loading wire:target="devilsAdvocate" class="text-xs text-zinc-400">Calling LLM…</div>
                @if ($critique)
                    <div class="mt-2 prose prose-sm max-w-none dark:prose-invert">{!! nl2br(e($critique)) !!}</div>
                @else
                    <p class="text-sm text-zinc-500">Click <em>Critique</em> for an LLM-generated devil's-advocate review of the matrix.</p>
                @endif
            </div>

            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
                <div class="flex items-center justify-between mb-2">
                    <div class="font-medium">Suggest hypotheses</div>
                    <button wire:click="suggestHypotheses" wire:loading.attr="disabled" class="btn-primary text-xs">Suggest</button>
                </div>
                <p class="text-sm text-zinc-500">Adds 3 LLM-generated competing hypotheses to the matrix.</p>
            </div>

            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4 md:col-span-2">
                <div class="flex items-center justify-between mb-2">
                    <div class="font-medium">Premortems</div>
                    <span class="text-xs text-zinc-400">{{ $premortems->count() }} stored</span>
                </div>
                @if ($matrix->hypotheses->isEmpty())
                    <p class="text-sm text-zinc-500">Add a hypothesis first.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($matrix->hypotheses->sortBy('column_index') as $h)
                            <div class="flex items-center justify-between">
                                <div class="text-sm">{{ $h->title }}</div>
                                <button wire:click="generatePremortem('{{ $h->id }}')" class="btn-secondary text-xs">Generate premortem</button>
                            </div>
                        @endforeach
                    </div>
                    @if ($premortems->isNotEmpty())
                        <hr class="my-3 border-zinc-200 dark:border-zinc-800">
                        @foreach ($premortems as $p)
                            <div class="mb-3 last:mb-0">
                                <div class="text-xs text-zinc-400 mb-1">{{ $matrix->hypotheses->firstWhere('id', $p->hypothesis_id)?->title }}</div>
                                <div class="text-sm">{{ $p->imagined_outcome }}</div>
                                @if ($p->failure_modes)
                                    <ul class="mt-1 text-xs text-zinc-500 list-disc pl-5">
                                        @foreach ($p->failure_modes as $fm)
                                            <li>{{ $fm['title'] ?? '?' }} <span class="text-zinc-400">(L={{ $fm['likelihood'] ?? '?' }}, I={{ $fm['impact'] ?? '?' }})</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    @endif
                @endif
            </div>

            <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4 md:col-span-2">
                <div class="flex items-center justify-between mb-2">
                    <div class="font-medium">Scenario trees</div>
                    <button wire:click="generateScenario" class="btn-primary text-xs">Generate scenario</button>
                </div>
                @if ($scenarios->isEmpty())
                    <p class="text-sm text-zinc-500">No scenarios yet.</p>
                @else
                    @foreach ($scenarios as $tree)
                        <details class="mb-2">
                            <summary class="cursor-pointer text-sm">{{ $tree->root_label }} <span class="text-xs text-zinc-400">({{ count((array) $tree->nodes) }} nodes)</span></summary>
                            <pre class="mt-2 text-xs text-zinc-500 bg-zinc-50 dark:bg-zinc-900 p-2 rounded overflow-auto">{{ json_encode($tree->nodes, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                        </details>
                    @endforeach
                @endif
            </div>
        </div>
    @endif
</div>
