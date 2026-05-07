<?php

declare(strict_types=1);

namespace App\Modules\Ach\Enums;

enum MatrixStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Completed = 'completed';
    case Archived = 'archived';
}
