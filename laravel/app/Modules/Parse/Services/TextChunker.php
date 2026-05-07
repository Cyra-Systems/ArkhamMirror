<?php

declare(strict_types=1);

namespace App\Modules\Parse\Services;

/**
 * Pure-function chunker. Splits long text into overlapping chunks suitable
 * for embedding. Mirrors the Python parse shard chunker (recursive paragraph
 * → sentence → word fallback).
 */
final class TextChunker
{
    public function __construct(
        public readonly int $chunkSize = 1200,
        public readonly int $chunkOverlap = 150,
    ) {}

    /**
     * @return list<array{text:string, start:int, end:int, index:int}>
     */
    public function chunk(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }

        // Try paragraph splitting first
        $paragraphs = preg_split('/\n\s*\n/u', $text) ?: [$text];

        $chunks = [];
        $buffer = '';
        $start = 0;
        $cursor = 0;
        $index = 0;
        foreach ($paragraphs as $p) {
            $p = trim($p);
            if ($p === '') {
                $cursor += 2;

                continue;
            }
            if (mb_strlen($buffer) + mb_strlen($p) + 2 <= $this->chunkSize) {
                $buffer .= ($buffer === '' ? '' : "\n\n").$p;
                $cursor += mb_strlen($p) + 2;
            } else {
                if ($buffer !== '') {
                    $chunks[] = [
                        'text' => $buffer,
                        'start' => $start,
                        'end' => $start + mb_strlen($buffer),
                        'index' => $index++,
                    ];
                    // Apply overlap
                    $overlap = mb_substr($buffer, max(0, mb_strlen($buffer) - $this->chunkOverlap));
                    $start = $start + mb_strlen($buffer) - mb_strlen($overlap);
                    $buffer = $overlap;
                }
                // If single paragraph still exceeds size, hard-split
                if (mb_strlen($p) > $this->chunkSize) {
                    $i = 0;
                    while ($i < mb_strlen($p)) {
                        $piece = mb_substr($p, $i, $this->chunkSize);
                        $chunks[] = [
                            'text' => $piece,
                            'start' => $cursor + $i,
                            'end' => $cursor + $i + mb_strlen($piece),
                            'index' => $index++,
                        ];
                        $i += $this->chunkSize - $this->chunkOverlap;
                    }
                    $buffer = '';
                    $start = $cursor + mb_strlen($p);
                } else {
                    $buffer = ($buffer === '' ? '' : $buffer."\n\n").$p;
                }
                $cursor += mb_strlen($p) + 2;
            }
        }
        if ($buffer !== '') {
            $chunks[] = [
                'text' => $buffer,
                'start' => $start,
                'end' => $start + mb_strlen($buffer),
                'index' => $index,
            ];
        }

        return $chunks;
    }
}
