<?php

declare(strict_types=1);

namespace App\Modules\Ach\Enums;

enum ConsistencyRating: string
{
    case HighlyConsistent = '++';
    case Consistent = '+';
    case Neutral = 'N';
    case Inconsistent = '-';
    case HighlyInconsistent = '--';
    case NotApplicable = 'N/A';

    public function score(): float
    {
        return match ($this) {
            self::HighlyConsistent => 2.0,
            self::Consistent => 1.0,
            self::Neutral => 0.0,
            self::Inconsistent => -1.0,
            self::HighlyInconsistent => -2.0,
            self::NotApplicable => 0.0,
        };
    }

    public function weight(): float
    {
        return $this === self::NotApplicable ? 0.0 : 1.0;
    }

    public function isInconsistent(): bool
    {
        return in_array($this, [self::Inconsistent, self::HighlyInconsistent], true);
    }
}
