<?php

declare(strict_types=1);

namespace App\Modules\Contradictions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Contradiction extends Model
{
    protected $table = 'arkham_contradictions.contradictions';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'claim_a_id', 'claim_b_id', 'description',
        'severity', 'status', 'evidence_ids', 'project_id',
    ];

    protected $casts = [
        'severity' => 'float',
        'evidence_ids' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Contradiction $c) {
            if (! $c->id) {
                $c->id = (string) Str::uuid();
            }
        });
    }
}
