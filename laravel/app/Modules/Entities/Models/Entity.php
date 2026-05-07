<?php

declare(strict_types=1);

namespace App\Modules\Entities\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Entity extends Model
{
    protected $table = 'arkham_entities.entities';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'canonical_name', 'type', 'aliases', 'attributes', 'document_ids',
        'credibility_score', 'mention_count', 'project_id',
        'first_mention_at', 'last_mention_at',
    ];

    protected $casts = [
        'aliases' => 'array',
        'attributes' => 'array',
        'document_ids' => 'array',
        'credibility_score' => 'float',
        'mention_count' => 'integer',
        'first_mention_at' => 'datetime',
        'last_mention_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Entity $e) {
            if (! $e->id) {
                $e->id = (string) Str::uuid();
            }
        });
    }
}
