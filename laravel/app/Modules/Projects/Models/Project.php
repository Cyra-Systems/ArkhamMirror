<?php

declare(strict_types=1);

namespace App\Modules\Projects\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Project extends Model
{
    protected $table = 'arkham_projects.projects';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'description', 'status', 'owner', 'metadata', 'tags', 'archived_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'tags' => 'array',
        'archived_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Project $p) {
            if (! $p->id) {
                $p->id = (string) Str::uuid();
            }
        });
    }
}
