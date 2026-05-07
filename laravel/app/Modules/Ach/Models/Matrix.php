<?php

declare(strict_types=1);

namespace App\Modules\Ach\Models;

use App\Modules\Ach\Enums\MatrixStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Matrix extends Model
{
    protected $table = 'arkham_ach.matrices';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'question',
        'description',
        'status',
        'author',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'status' => MatrixStatus::class,
    ];

    protected static function booted(): void
    {
        static::creating(function (Matrix $m) {
            if (! $m->id) {
                $m->id = (string) Str::uuid();
            }
            $m->status ??= MatrixStatus::Draft;
        });
    }

    public function hypotheses(): HasMany
    {
        return $this->hasMany(Hypothesis::class, 'matrix_id');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(Evidence::class, 'matrix_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class, 'matrix_id');
    }
}
