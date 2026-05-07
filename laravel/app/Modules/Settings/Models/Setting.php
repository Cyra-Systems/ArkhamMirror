<?php

declare(strict_types=1);

namespace App\Modules\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'arkham_settings.settings';

    protected $fillable = ['group', 'key', 'value', 'type', 'is_secret'];

    protected $casts = [
        'value' => 'array',
        'is_secret' => 'boolean',
    ];
}
