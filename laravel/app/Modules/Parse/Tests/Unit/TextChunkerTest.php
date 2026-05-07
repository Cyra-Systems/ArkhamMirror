<?php

declare(strict_types=1);

namespace App\Modules\Parse\Tests\Unit;

use App\Modules\Parse\Services\TextChunker;
use PHPUnit\Framework\TestCase;

final class TextChunkerTest extends TestCase
{
    public function test_returns_empty_for_empty_input(): void
    {
        $this->assertSame([], (new TextChunker)->chunk(''));
        $this->assertSame([], (new TextChunker)->chunk('   '));
    }

    public function test_short_input_yields_single_chunk(): void
    {
        $chunks = (new TextChunker(1000))->chunk('Hello world.');
        $this->assertCount(1, $chunks);
        $this->assertSame('Hello world.', $chunks[0]['text']);
        $this->assertSame(0, $chunks[0]['index']);
    }

    public function test_long_input_is_split(): void
    {
        $text = str_repeat('Sentence one.  Sentence two.  ', 200);
        $chunks = (new TextChunker(500, 50))->chunk($text);
        $this->assertGreaterThan(1, count($chunks));
        foreach ($chunks as $c) {
            $this->assertLessThanOrEqual(500, mb_strlen($c['text']));
        }
    }

    public function test_paragraphs_are_respected(): void
    {
        $text = "Paragraph one.\n\nParagraph two.\n\nParagraph three.";
        $chunks = (new TextChunker(1000))->chunk($text);
        $this->assertCount(1, $chunks);
        $this->assertStringContainsString('Paragraph one.', $chunks[0]['text']);
        $this->assertStringContainsString('Paragraph three.', $chunks[0]['text']);
    }
}
