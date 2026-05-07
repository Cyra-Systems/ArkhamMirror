<?php

declare(strict_types=1);

namespace App\Frame\Manifest;

final class SubRoute
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $route,
        public readonly string $icon,
        public readonly ?string $badgeEndpoint = null,
        public readonly ?string $badgeType = null,
    ) {}

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'route' => $this->route,
            'icon' => $this->icon,
            'badge_endpoint' => $this->badgeEndpoint,
            'badge_type' => $this->badgeType,
        ];
    }
}
