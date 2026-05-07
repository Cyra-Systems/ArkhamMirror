<?php

declare(strict_types=1);

namespace App\Modules\Export\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ExportJob extends Model
{
    protected $table = 'arkham_export.exports';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'kind', 'subject_type', 'subject_id', 'template_id',
        'storage_path', 'size_bytes', 'status', 'parameters',
        'error', 'owner', 'project_id', 'completed_at',
    ];

    protected $casts = [
        'parameters' => 'array',
        'completed_at' => 'datetime',
        'size_bytes' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (ExportJob $e) {
            if (! $e->id) {
                $e->id = (string) Str::uuid();
            }
            $e->status ??= 'queued';
        });
    }
}
