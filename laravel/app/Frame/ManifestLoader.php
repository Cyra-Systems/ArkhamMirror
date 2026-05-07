<?php

declare(strict_types=1);

namespace App\Frame;

use App\Frame\Manifest\DependencyConfig;
use App\Frame\Manifest\EventConfig;
use App\Frame\Manifest\NavigationConfig;
use App\Frame\Manifest\ShardManifest;
use App\Frame\Manifest\StateConfig;
use App\Frame\Manifest\SubRoute;
use App\Frame\Manifest\UIConfig;
use Symfony\Component\Yaml\Yaml;

final class ManifestLoader
{
    /**
     * Load and parse a manifest YAML file into a typed ShardManifest.
     */
    public function load(string $path): ShardManifest
    {
        if (! is_file($path)) {
            throw new \RuntimeException("Manifest file not found: {$path}");
        }

        /** @var array<string,mixed> $raw */
        $raw = Yaml::parseFile($path) ?? [];

        return $this->fromArray($raw);
    }

    /** @param array<string,mixed> $raw */
    public function fromArray(array $raw): ShardManifest
    {
        $name = (string) ($raw['name'] ?? '');
        if ($name === '') {
            throw new \InvalidArgumentException('Manifest missing required field: name');
        }

        $navigation = null;
        if (isset($raw['navigation']) && is_array($raw['navigation'])) {
            $nav = $raw['navigation'];
            $subRoutes = [];
            foreach (($nav['sub_routes'] ?? []) as $sr) {
                if (! is_array($sr)) {
                    continue;
                }
                $subRoutes[] = new SubRoute(
                    id: (string) ($sr['id'] ?? ''),
                    label: (string) ($sr['label'] ?? ''),
                    route: (string) ($sr['route'] ?? ''),
                    icon: (string) ($sr['icon'] ?? ''),
                    badgeEndpoint: isset($sr['badge_endpoint']) ? (string) $sr['badge_endpoint'] : null,
                    badgeType: isset($sr['badge_type']) ? (string) $sr['badge_type'] : null,
                );
            }
            $navigation = new NavigationConfig(
                category: (string) ($nav['category'] ?? 'System'),
                order: (int) ($nav['order'] ?? 99),
                icon: (string) ($nav['icon'] ?? 'Box'),
                label: (string) ($nav['label'] ?? $name),
                route: (string) ($nav['route'] ?? "/{$name}"),
                badgeEndpoint: isset($nav['badge_endpoint']) ? (string) $nav['badge_endpoint'] : null,
                badgeType: isset($nav['badge_type']) ? (string) $nav['badge_type'] : null,
                subRoutes: $subRoutes,
            );
        }

        $dependencies = null;
        if (isset($raw['dependencies']) && is_array($raw['dependencies'])) {
            $dependencies = new DependencyConfig(
                services: array_values(array_map('strval', (array) ($raw['dependencies']['services'] ?? []))),
                optional: array_values(array_map('strval', (array) ($raw['dependencies']['optional'] ?? []))),
                shards: array_values(array_map('strval', (array) ($raw['dependencies']['shards'] ?? []))),
            );
        }

        $events = null;
        if (isset($raw['events']) && is_array($raw['events'])) {
            $events = new EventConfig(
                publishes: array_values(array_map('strval', (array) ($raw['events']['publishes'] ?? []))),
                subscribes: array_values(array_map('strval', (array) ($raw['events']['subscribes'] ?? []))),
            );
        }

        $state = null;
        if (isset($raw['state']) && is_array($raw['state'])) {
            $state = new StateConfig(
                strategy: (string) ($raw['state']['strategy'] ?? 'none'),
                urlParams: array_values(array_map('strval', (array) ($raw['state']['url_params'] ?? []))),
                localKeys: array_values(array_map('strval', (array) ($raw['state']['local_keys'] ?? []))),
            );
        }

        $ui = null;
        if (isset($raw['ui']) && is_array($raw['ui'])) {
            $u = $raw['ui'];
            $ui = new UIConfig(
                hasCustomUi: (bool) ($u['has_custom_ui'] ?? false),
                idField: (string) ($u['id_field'] ?? 'id'),
                selectable: (bool) ($u['selectable'] ?? true),
                listEndpoint: isset($u['list_endpoint']) ? (string) $u['list_endpoint'] : null,
                detailEndpoint: isset($u['detail_endpoint']) ? (string) $u['detail_endpoint'] : null,
                listFilters: (array) ($u['list_filters'] ?? []),
                listColumns: (array) ($u['list_columns'] ?? []),
                bulkActions: (array) ($u['bulk_actions'] ?? []),
                rowActions: (array) ($u['row_actions'] ?? []),
                primaryAction: isset($u['primary_action']) && is_array($u['primary_action']) ? $u['primary_action'] : null,
                actions: (array) ($u['actions'] ?? []),
            );
        }

        return new ShardManifest(
            name: $name,
            version: (string) ($raw['version'] ?? '0.1.0'),
            description: (string) ($raw['description'] ?? ''),
            entryPoint: (string) ($raw['entry_point'] ?? ''),
            apiPrefix: (string) ($raw['api_prefix'] ?? "/api/{$name}"),
            requiresFrame: (string) ($raw['requires_frame'] ?? '>=0.1.0'),
            navigation: $navigation,
            dependencies: $dependencies,
            capabilities: array_values(array_map('strval', (array) ($raw['capabilities'] ?? []))),
            events: $events,
            state: $state,
            ui: $ui,
        );
    }
}
