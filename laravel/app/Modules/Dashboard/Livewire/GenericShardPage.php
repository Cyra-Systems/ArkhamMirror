<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Livewire;

use App\Frame\Frame;
use Livewire\Component;

/**
 * Used as a fallback for shards that haven't yet got a dedicated Livewire UI.
 * Renders the manifest summary + a link to the JSON API endpoint.
 */
class GenericShardPage extends Component
{
    public string $shard = '';

    public function mount(string $shard): void
    {
        $this->shard = $shard;
    }

    public function render()
    {
        $frame = app(Frame::class);
        $shard = $frame->shard($this->shard);
        $manifest = $shard?->manifest()->toArray() ?? [];

        return view('dashboard::generic', [
            'shard' => $this->shard,
            'manifest' => $manifest,
        ])->layout('layouts.app', ['title' => $manifest['navigation']['label'] ?? $this->shard]);
    }
}
