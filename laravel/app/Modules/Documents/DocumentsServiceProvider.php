<?php

declare(strict_types=1);

namespace App\Modules\Documents;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Documents\Services\DocumentService;

final class DocumentsServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'documents';
    }

    protected function shardClass(): string
    {
        return DocumentsShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(DocumentService::class);
    }

    protected function loadLivewireComponents(): void
    {
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('documents.list', \App\Modules\Documents\Livewire\DocumentListPage::class);
        }
    }
}
