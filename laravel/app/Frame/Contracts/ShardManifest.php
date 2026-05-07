<?php

declare(strict_types=1);

namespace App\Frame\Contracts;

interface ShardManifest
{
    public function name(): string;

    public function version(): string;

    public function description(): string;

    public function entryPoint(): string;

    public function apiPrefix(): string;

    public function requiresFrame(): string;

    /** @return array<string,mixed> */
    public function toArray(): array;
}
