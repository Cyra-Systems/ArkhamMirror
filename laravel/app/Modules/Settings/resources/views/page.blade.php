@section('title', 'Settings')
@section('header', 'Settings')

<div class="space-y-6">
    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
        <h2 class="font-medium mb-2">Add / update a setting</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
            <input wire:model="group" placeholder="group"
                class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm">
            <input wire:model="key" placeholder="key"
                class="rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm">
            <input wire:model="value" placeholder="value"
                class="md:col-span-2 rounded-md border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-sm">
        </div>
        <button wire:click="save" class="mt-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-1.5 rounded-md text-sm">Save</button>
    </div>

    @forelse ($settings as $group => $rows)
        <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
            <div class="px-4 py-2 bg-zinc-50 dark:bg-zinc-900 font-mono text-xs uppercase tracking-wider">{{ $group }}</div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($rows as $r)
                        <tr>
                            <td class="px-4 py-2 font-mono w-1/3">{{ $r->key }}</td>
                            <td class="px-4 py-2 text-zinc-600 dark:text-zinc-300">
                                @if ($r->is_secret) <span class="text-zinc-400">****</span>
                                @else {{ json_encode($r->value, JSON_UNESCAPED_UNICODE) }}
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right">
                                <button wire:click="delete('{{ $group }}', '{{ $r->key }}')"
                                    wire:confirm="Delete {{ $group }}.{{ $r->key }}?"
                                    class="text-rose-500 hover:text-rose-700 text-xs">Delete</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="text-zinc-400 text-sm text-center py-8 rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800">
            No settings stored yet.
        </div>
    @endforelse
</div>
