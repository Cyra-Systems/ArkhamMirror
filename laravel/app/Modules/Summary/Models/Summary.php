<?php

declare(strict_types=1);

namespace App\Modules\Summary\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Summary extends Model
{
    protected $table = 'arkham_summary.summaries';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'subject_type', 'subject_id', 'content',
        'format', 'citations', 'model', 'project_id',
    ];

    protected $casts = ['citations' => 'array'];

    protected static function booted(): void
    {
        static::creating(function (Summary $s) {
            if (! $s->id) {
                $s->id = (string) Str::uuid();
            }
        });
    }
}
