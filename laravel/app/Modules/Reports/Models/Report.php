<?php

declare(strict_types=1);

namespace App\Modules\Reports\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Report extends Model
{
    protected $table = 'arkham_reports.reports';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'title', 'summary', 'sections', 'metadata',
        'template_id', 'export_id', 'project_id', 'status', 'owner',
    ];

    protected $casts = [
        'sections' => 'array',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Report $r) {
            if (! $r->id) {
                $r->id = (string) Str::uuid();
            }
        });
    }
}
