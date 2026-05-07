@section('title', 'ACH')
@section('header', 'Analysis of Competing Hypotheses')

<div class="space-y-6">
    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-5">
        <h2 class="font-medium mb-3">New matrix</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <input wire:model="newName" placeholder="Matrix name"
                class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2">
            <input wire:model="newQuestion" placeholder="Analytic question (e.g. Why did X happen?)"
                class="md:col-span-2 rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2">
        </div>
        @error('newName') <p class="text-rose-500 text-xs mt-2">{{ $message }}</p> @enderror
        @error('newQuestion') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
        <button wire:click="create" class="mt-3 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-1.5 rounded-md">Create</button>
    </div>

    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
                <tr>
                    <th class="px-4 py-2">Name</th>
                    <th class="px-4 py-2">Question</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Updated</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($matrices as $m)
                    <tr>
                        <td class="px-4 py-2"><a href="/ach/{{ $m->id }}" class="text-indigo-500 hover:underline">{{ $m->name }}</a></td>
                        <td class="px-4 py-2 text-zinc-600 dark:text-zinc-300 truncate max-w-md">{{ $m->question }}</td>
                        <td class="px-4 py-2"><span class="inline-block bg-zinc-100 dark:bg-zinc-800 text-xs px-2 py-0.5 rounded">{{ $m->status->value ?? 'draft' }}</span></td>
                        <td class="px-4 py-2 text-xs text-zinc-400">{{ $m->updated_at?->diffForHumans() }}</td>
                        <td class="px-4 py-2 text-right">
                            <button wire:click="delete('{{ $m->id }}')" wire:confirm="Delete this matrix?"
                                class="text-rose-500 hover:text-rose-700 text-xs">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-4 text-zinc-400 text-center">No matrices yet — create one above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
