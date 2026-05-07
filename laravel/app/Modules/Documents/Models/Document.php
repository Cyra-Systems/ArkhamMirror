<?php

declare(strict_types=1);

namespace App\Modules\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Document extends Model
{
    protected $table = 'arkham_documents.documents';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'title',
        'mime_type',
        'extension',
        'size_bytes',
        'hash_sha256',
        'storage_path',
        'source',
        'metadata',
        'status',
        'page_count',
        'extracted_text',
        'language',
        'project_id',
        'uploaded_by',
        'processed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'processed_at' => 'datetime',
        'size_bytes' => 'integer',
        'page_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Document $d) {
            if (! $d->id) {
                $d->id = (string) Str::uuid();
            }
            $d->status ??= 'uploaded';
        });
    }
}
