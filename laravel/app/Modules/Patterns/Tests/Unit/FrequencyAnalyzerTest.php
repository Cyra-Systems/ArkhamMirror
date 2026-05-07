<?php

declare(strict_types=1);

namespace App\Modules\Patterns\Tests\Unit;

use App\Modules\Patterns\Services\FrequencyAnalyzer;
use PHPUnit\Framework\TestCase;

final class FrequencyAnalyzerTest extends TestCase
{
    public function test_tokenize_drops_stopwords_and_short_terms(): void
    {
        $a = new FrequencyAnalyzer(minLength: 3);
        $tokens = $a->tokenize('The quick brown fox jumps over the lazy dog.');
        $this->assertSame(['quick', 'brown', 'fox', 'jumps', 'over', 'lazy', 'dog'], $tokens);
    }

    public function test_frequency_returns_top_terms_in_descending_order(): void
    {
        $a = new FrequencyAnalyzer;
        $docs = [
            'apple banana apple cherry apple',
            'banana cherry banana apple',
        ];
        $top = $a->frequency($docs, 5);
        $this->assertSame('apple', $top[0]['term']);
        $this->assertSame('banana', $top[1]['term']);
        $this->assertSame('cherry', $top[2]['term']);
    }

    public function test_bigrams_are_collected(): void
    {
        $a = new FrequencyAnalyzer;
        $docs = ['quick brown fox quick brown fox quick brown'];
        $bg = $a->bigrams($docs, 5);
        $names = array_column($bg, 'bigram');
        $this->assertContains('quick brown', $names);
        $this->assertContains('brown fox', $names);
    }

    public function test_cooccurrence_with_jaccard(): void
    {
        $a = new FrequencyAnalyzer;
        $docs = [
            'apple banana cherry',
            'apple banana date',
            'apple cherry date',
        ];
        $co = $a->coOccurrence($docs, 10);
        $byPair = collect($co)->mapWithKeys(fn ($r) => [$r['a'].'|'.$r['b'] => $r])->all();
        // apple+banana co-occur in 2/3 docs, apple alone in 3, banana in 2 → jaccard 2/3 = 0.6667
        $this->assertGreaterThan(0.5, $byPair['apple|banana']['jaccard']);
        $this->assertSame(2, $byPair['apple|banana']['count']);
    }
}
