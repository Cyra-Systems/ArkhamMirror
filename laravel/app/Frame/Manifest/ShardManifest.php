<?php

declare(strict_types=1);

namespace App\Frame\Manifest;

use App\Frame\Contracts\ShardManifest as ShardManifestContract;

/**
 * Manifest v5 — mirrors packages/arkham-frame/arkham_frame/shard_interface.py:86-192.
 */
final class ShardManifest implements ShardManifestContract
{
    /**
     * @param  list<string>  $capabilities
     */
    public function __construct(
        private readonly string $name,
        private readonly string $version,
        private readonly string $description = '',
        private readonly string $entryPoint = '',
        private readonly string $apiPrefix = '',
        private readonly string $requiresFrame = '>=0.1.0',
        public readonly ?NavigationConfig $navigation = null,
        public readonly ?DependencyConfig $dependencies = null,
        public readonly array $capabilities = [],
        public readonly ?EventConfig $events = null,
        public readonly ?StateConfig $state = null,
        public readonly ?UIConfig $ui = null,
    ) {}

    public function name(): string
    {
        return $this->name;
    }

    public function version(): string
    {
        return $this->version;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function entryPoint(): string
    {
        return $this->entryPoint;
    }

    public function apiPrefix(): string
    {
        return $this->apiPrefix;
    }

    public function requiresFrame(): string
    {
        return $this->requiresFrame;
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        $out = [
            'name' => $this->name,
            'version' => $this->version,
            'description' => $this->description,
            'entry_point' => $this->entryPoint,
            'api_prefix' => $this->apiPrefix,
            'requires_frame' => $this->requiresFrame,
        ];
        if ($this->navigation) {
            $out['navigation'] = $this->navigation->toArray();
        }
        if ($this->dependencies) {
            $out['dependencies'] = $this->dependencies->toArray();
        }
        if ($this->capabilities) {
            $out['capabilities'] = $this->capabilities;
        }
        if ($this->events) {
            $out['events'] = $this->events->toArray();
        }
        if ($this->state) {
            $out['state'] = $this->state->toArray();
        }
        if ($this->ui) {
            $out['ui'] = $this->ui->toArray();
        }

        return $out;
    }
}
