<?php

declare(strict_types=1);

namespace App\Frame\Services;

use App\Frame\Contracts\OcrProvider;
use Aws\Textract\TextractClient;

/**
 * AWS Textract-backed OCR. Replaces the Python PaddleOCR stack.
 */
final class OcrService implements OcrProvider
{
    public function __construct(
        private readonly TextractClient $textract,
    ) {}

    public function extract(string $path, array $options = []): array
    {
        if (! is_readable($path)) {
            throw new \InvalidArgumentException("Cannot read file: {$path}");
        }

        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new \RuntimeException("Failed to read file: {$path}");
        }

        $result = $this->textract->detectDocumentText([
            'Document' => ['Bytes' => $bytes],
        ]);

        $blocks = $result['Blocks'] ?? [];
        $lines = [];
        $confidences = [];
        foreach ($blocks as $b) {
            if (($b['BlockType'] ?? '') === 'LINE') {
                $lines[] = (string) ($b['Text'] ?? '');
                $confidences[] = (float) ($b['Confidence'] ?? 0);
            }
        }

        return [
            'text' => implode("\n", $lines),
            'blocks' => $blocks,
            'language' => $options['language'] ?? null,
            'confidence' => $confidences ? array_sum($confidences) / count($confidences) : null,
        ];
    }
}
