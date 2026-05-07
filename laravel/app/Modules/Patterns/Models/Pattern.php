<?php

declare(strict_types=1);

namespace App\Modules\Patterns\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pattern extends Model
{
    protected $table = 'arkham_patterns.patterns';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'kind', 'description',
        'signature', 'matches', 'confidence',
        'occurrence_count', 'project_id',
    ];

    protected $casts = [
        'signature' => 'array',
        'matches' => 'array',
        'confidence' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Pattern $p) {
            if (! $p->id) {
                $p->id = (string) Str::uuid();
            }
        });
    }
}
