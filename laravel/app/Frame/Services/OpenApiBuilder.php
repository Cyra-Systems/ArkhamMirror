<?php

declare(strict_types=1);

namespace App\Frame\Services;

use App\Frame\Frame;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Builds a minimal OpenAPI 3.1 document from the registered API routes
 * and the loaded shard manifests. Not a full schema-extraction tool —
 * just enough to expose the endpoint inventory at /openapi.json.
 */
final class OpenApiBuilder
{
    public function __construct(
        private readonly Frame $frame,
    ) {}

    /** @return array<string,mixed> */
    public function build(): array
    {
        $paths = [];
        foreach (RouteFacade::getRoutes() as $route) {
            /** @var Route $route */
            $uri = '/'.ltrim($route->uri(), '/');
            if (! str_starts_with($uri, '/api/')) {
                continue;
            }
            $methods = array_diff($route->methods(), ['HEAD']);
            foreach ($methods as $method) {
                $paths[$uri][strtolower($method)] = [
                    'summary' => $this->summaryFor($route),
                    'tags' => [$this->tagFor($uri)],
                    'responses' => [
                        '200' => ['description' => 'OK'],
                        '4XX' => ['description' => 'Client error'],
                        '5XX' => ['description' => 'Server error'],
                    ],
                ];
            }
        }
        ksort($paths);

        $tags = [];
        foreach ($this->frame->shards() as $shard) {
            $m = $shard->manifest();
            $tags[] = [
                'name' => $m->name(),
                'description' => $m->description(),
            ];
        }
        usort($tags, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'Shattered API',
                'version' => $this->frame->version(),
                'description' => 'API surface of the Shattered Frame and all enabled shards.',
            ],
            'servers' => [['url' => rtrim((string) config('app.url'), '/').'/']],
            'tags' => $tags,
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    'bearer' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'sanctum'],
                ],
            ],
        ];
    }

    private function summaryFor(Route $route): string
    {
        $name = $route->getName() ?: '';
        if ($name) {
            return $name;
        }
        $action = $route->getActionName();
        if ($action === 'Closure') {
            return $route->methods()[0].' '.$route->uri();
        }

        return $action;
    }

    private function tagFor(string $uri): string
    {
        $parts = explode('/', trim($uri, '/'));

        return $parts[1] ?? 'frame';
    }
}
