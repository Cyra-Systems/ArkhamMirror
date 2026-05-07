<?php

declare(strict_types=1);

namespace App\Modules\Timeline\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TimelineEvent extends Model
{
    protected $table = 'arkham_timeline.events';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'title', 'description', 'occurred_at', 'ended_at',
        'category', 'entity_ids', 'document_ids', 'attributes',
        'confidence', 'project_id',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'ended_at' => 'datetime',
        'entity_ids' => 'array',
        'document_ids' => 'array',
        'attributes' => 'array',
        'confidence' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (TimelineEvent $e) {
            if (! $e->id) {
                $e->id = (string) Str::uuid();
            }
        });
    }
}
