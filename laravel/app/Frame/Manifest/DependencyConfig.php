<?php

declare(strict_types=1);

namespace App\Frame\Manifest;

final class DependencyConfig
{
    /**
     * @param  list<string>  $services
     * @param  list<string>  $optional
     * @param  list<string>  $shards
     */
    public function __construct(
        public readonly array $services = [],
        public readonly array $optional = [],
        public readonly array $shards = [],
    ) {}

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'services' => $this->services,
            'optional' => $this->optional,
            'shards' => $this->shards,
        ];
    }
}
