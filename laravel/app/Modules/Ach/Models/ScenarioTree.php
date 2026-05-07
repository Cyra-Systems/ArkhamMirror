<?php

declare(strict_types=1);

namespace App\Modules\Ach\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ScenarioTree extends Model
{
    protected $table = 'arkham_ach.scenario_trees';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'matrix_id', 'root_label', 'nodes', 'metadata', 'author',
    ];

    protected $casts = [
        'nodes' => 'array',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (ScenarioTree $s) {
            if (! $s->id) {
                $s->id = (string) Str::uuid();
            }
        });
    }

    public function matrix(): BelongsTo
    {
        return $this->belongsTo(Matrix::class, 'matrix_id');
    }
}
