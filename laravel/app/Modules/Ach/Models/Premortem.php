<?php

declare(strict_types=1);

namespace App\Modules\Ach\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Premortem extends Model
{
    protected $table = 'arkham_ach.premortems';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'matrix_id', 'hypothesis_id', 'imagined_outcome',
        'failure_modes', 'rationale', 'author',
    ];

    protected $casts = [
        'failure_modes' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Premortem $p) {
            if (! $p->id) {
                $p->id = (string) Str::uuid();
            }
        });
    }

    public function matrix(): BelongsTo
    {
        return $this->belongsTo(Matrix::class, 'matrix_id');
    }

    public function hypothesis(): BelongsTo
    {
        return $this->belongsTo(Hypothesis::class, 'hypothesis_id');
    }
}
