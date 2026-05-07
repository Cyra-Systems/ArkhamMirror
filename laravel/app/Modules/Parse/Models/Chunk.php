<?php

declare(strict_types=1);

namespace App\Modules\Parse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Chunk extends Model
{
    protected $table = 'arkham_parse.chunks';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'document_id', 'chunk_index', 'text',
        'start_offset', 'end_offset', 'token_count', 'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'chunk_index' => 'integer',
        'start_offset' => 'integer',
        'end_offset' => 'integer',
        'token_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Chunk $c) {
            if (! $c->id) {
                $c->id = (string) Str::uuid();
            }
        });
    }
}
