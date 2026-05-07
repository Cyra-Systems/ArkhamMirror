<?php

declare(strict_types=1);

namespace App\Modules\Credibility\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CredibilitySource extends Model
{
    protected $table = 'arkham_credibility.sources';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'name', 'domain', 'type', 'score', 'factors', 'rationale'];

    protected $casts = [
        'factors' => 'array',
        'score' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (CredibilitySource $s) {
            if (! $s->id) {
                $s->id = (string) Str::uuid();
            }
        });
    }
}
