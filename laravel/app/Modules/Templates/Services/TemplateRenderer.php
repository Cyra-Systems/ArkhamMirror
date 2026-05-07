<?php

declare(strict_types=1);

namespace App\Modules\Templates\Services;

use App\Modules\Templates\Models\Template;
use Illuminate\Support\Str;
use League\CommonMark\CommonMarkConverter;

/**
 * Variable substitution + (optional) Markdown → HTML.
 *
 * Supports {{ variable }} placeholders. Missing variables raise
 * RuntimeException unless they have a default.
 */
final class TemplateRenderer
{
    /** @param array<string,scalar|null> $vars */
    public function render(Template $template, array $vars): string
    {
        $defined = collect($template->variables ?? [])->keyBy('name');

        // Inject defaults
        foreach ($defined as $def) {
            $name = (string) ($def['name'] ?? '');
            if (! array_key_exists($name, $vars) && array_key_exists('default', (array) $def)) {
                $vars[$name] = $def['default'];
            }
            if (($def['required'] ?? false) && ($vars[$name] ?? null) === null) {
                throw new \RuntimeException("Required variable missing: {$name}");
            }
        }

        $rendered = preg_replace_callback('/\{\{\s*([a-zA-Z_][a-zA-Z0-9_\.]*)\s*\}\}/', function (array $m) use ($vars): string {
            $key = $m[1];
            if (! array_key_exists($key, $vars)) {
                return $m[0];
            }

            return e((string) $vars[$key]);
        }, $template->content);

        if ($template->format === 'markdown') {
            return (new CommonMarkConverter)->convert((string) $rendered)->getContent();
        }

        return (string) $rendered;
    }
}
