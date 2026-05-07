<?php

declare(strict_types=1);

namespace App\Frame\Manifest;

final class NavigationConfig
{
    public const CATEGORIES = ['System', 'Data', 'Search', 'Analysis', 'Visualize', 'Export'];

    /**
     * @param  list<SubRoute>  $subRoutes
     */
    public function __construct(
        public readonly string $category,
        public readonly int $order,
        public readonly string $icon,
        public readonly string $label,
        public readonly string $route,
        public readonly ?string $badgeEndpoint = null,
        public readonly ?string $badgeType = null,
        public readonly array $subRoutes = [],
    ) {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw new \InvalidArgumentException("Invalid navigation category: {$category}");
        }
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'category' => $this->category,
            'order' => $this->order,
            'icon' => $this->icon,
            'label' => $this->label,
            'route' => $this->route,
            'badge_endpoint' => $this->badgeEndpoint,
            'badge_type' => $this->badgeType,
            'sub_routes' => array_map(fn (SubRoute $sr) => $sr->toArray(), $this->subRoutes),
        ];
    }
}
