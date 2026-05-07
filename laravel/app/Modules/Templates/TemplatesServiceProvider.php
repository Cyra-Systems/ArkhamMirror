<?php

declare(strict_types=1);

namespace App\Modules\Templates;

use App\Frame\Support\ShardServiceProvider;
use App\Modules\Templates\Services\TemplateRenderer;

final class TemplatesServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return 'templates';
    }

    protected function shardClass(): string
    {
        return TemplatesShard::class;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(TemplateRenderer::class);
    }
}
