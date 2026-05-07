<?php

declare(strict_types=1);

namespace App\Modules\Ach\Enums;

enum EvidenceType: string
{
    case Fact = 'fact';
    case Testimony = 'testimony';
    case Document = 'document';
    case Physical = 'physical';
    case Circumstantial = 'circumstantial';
    case Inference = 'inference';
}
