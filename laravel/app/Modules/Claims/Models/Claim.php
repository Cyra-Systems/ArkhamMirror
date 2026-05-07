<?php

declare(strict_types=1);

namespace App\Modules\Claims\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Claim extends Model
{
    protected $table = 'arkham_claims.claims';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'text', 'type', 'confidence', 'entities', 'document_ids',
        'source_document_id', 'project_id', 'author', 'status',
    ];

    protected $casts = [
        'entities' => 'array',
        'document_ids' => 'array',
        'confidence' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Claim $c) {
            if (! $c->id) {
                $c->id = (string) Str::uuid();
            }
        });
    }
}
