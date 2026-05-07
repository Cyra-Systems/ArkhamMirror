<?php

declare(strict_types=1);

namespace App\Modules\Ach\Models;

use App\Modules\Ach\Enums\ConsistencyRating;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Rating extends Model
{
    protected $table = 'arkham_ach.ratings';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'matrix_id',
        'hypothesis_id',
        'evidence_id',
        'rating',
        'confidence',
        'notes',
        'rationale',
    ];

    protected $casts = [
        'rating' => ConsistencyRating::class,
        'confidence' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Rating $r) {
            if (! $r->id) {
                $r->id = (string) Str::uuid();
            }
            $r->confidence ??= 1.0;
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

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(Evidence::class, 'evidence_id');
    }
}
