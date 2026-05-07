<?php

declare(strict_types=1);

namespace App\Modules\Templates\Tests\Unit;

use App\Modules\Templates\Models\Template;
use App\Modules\Templates\Services\TemplateRenderer;
use PHPUnit\Framework\TestCase;

final class TemplateRendererTest extends TestCase
{
    public function test_substitutes_simple_variables(): void
    {
        $t = new Template;
        $t->content = 'Hello, {{ name }}!';
        $t->format = 'html';
        $t->variables = [['name' => 'name', 'type' => 'string', 'required' => true]];

        $out = (new TemplateRenderer)->render($t, ['name' => 'world']);
        $this->assertSame('Hello, world!', $out);
    }

    public function test_renders_markdown(): void
    {
        $t = new Template;
        $t->content = "# Title\n\nBody for {{ who }}.";
        $t->format = 'markdown';
        $t->variables = [['name' => 'who', 'required' => true]];

        $out = (new TemplateRenderer)->render($t, ['who' => 'Bob']);
        $this->assertStringContainsString('<h1>', $out);
        $this->assertStringContainsString('Bob', $out);
    }

    public function test_throws_on_missing_required_variable(): void
    {
        $t = new Template;
        $t->content = 'Hi {{ name }}';
        $t->format = 'html';
        $t->variables = [['name' => 'name', 'required' => true]];
        $this->expectException(\RuntimeException::class);
        (new TemplateRenderer)->render($t, []);
    }

    public function test_uses_defaults(): void
    {
        $t = new Template;
        $t->content = 'Hi {{ name }}';
        $t->format = 'html';
        $t->variables = [['name' => 'name', 'default' => 'guest']];

        $out = (new TemplateRenderer)->render($t, []);
        $this->assertSame('Hi guest', $out);
    }

    public function test_escapes_html_in_substituted_values(): void
    {
        $t = new Template;
        $t->content = 'Hi {{ name }}';
        $t->format = 'html';
        $t->variables = [['name' => 'name']];

        $out = (new TemplateRenderer)->render($t, ['name' => '<script>alert(1)</script>']);
        $this->assertStringNotContainsString('<script>', $out);
        $this->assertStringContainsString('&lt;script&gt;', $out);
    }
}
