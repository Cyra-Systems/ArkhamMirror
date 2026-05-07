@section('title', 'Documents')
@section('header', 'Documents')

<div class="space-y-6">
    <form wire:submit="save" class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-4">
        <div class="flex items-center gap-3">
            <input type="file" wire:model="upload" class="text-sm text-zinc-700 dark:text-zinc-300">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-1.5 rounded-md text-sm">Upload</button>
        </div>
        @error('upload') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
        <div wire:loading wire:target="upload" class="text-xs text-zinc-400 mt-1">Uploading…</div>
    </form>

    <div class="rounded-lg bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-900 text-left text-zinc-500">
                <tr>
                    <th class="px-4 py-2">Title</th>
                    <th class="px-4 py-2">Type</th>
                    <th class="px-4 py-2 text-right">Size</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Updated</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($documents as $d)
                    <tr>
                        <td class="px-4 py-2 truncate max-w-md">{{ $d->title }}</td>
                        <td class="px-4 py-2 text-xs text-zinc-500">{{ $d->mime_type }}</td>
                        <td class="px-4 py-2 text-right font-mono text-xs">{{ number_format($d->size_bytes / 1024, 1) }} KB</td>
                        <td class="px-4 py-2"><span class="inline-block bg-zinc-100 dark:bg-zinc-800 text-xs px-2 py-0.5 rounded">{{ $d->status }}</span></td>
                        <td class="px-4 py-2 text-xs text-zinc-400">{{ $d->updated_at?->diffForHumans() }}</td>
                        <td class="px-4 py-2 text-right">
                            <button wire:click="delete('{{ $d->id }}')" wire:confirm="Delete this document?"
                                class="text-rose-500 hover:text-rose-700 text-xs">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-4 text-zinc-400 text-center">No documents yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
