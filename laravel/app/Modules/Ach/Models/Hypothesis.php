<?php

declare(strict_types=1);

namespace App\Modules\Ach\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Hypothesis extends Model
{
    protected $table = 'arkham_ach.hypotheses';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'matrix_id',
        'title',
        'description',
        'column_index',
        'author',
        'is_lead',
        'notes',
    ];

    protected $casts = [
        'is_lead' => 'boolean',
        'column_index' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Hypothesis $h) {
            if (! $h->id) {
                $h->id = (string) Str::uuid();
            }
        });
    }

    public function matrix(): BelongsTo
    {
        return $this->belongsTo(Matrix::class, 'matrix_id');
    }
}
