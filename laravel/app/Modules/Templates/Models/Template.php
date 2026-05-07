<?php

declare(strict_types=1);

namespace App\Modules\Templates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Template extends Model
{
    protected $table = 'arkham_templates.templates';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'slug', 'format', 'category', 'content', 'variables',
        'metadata', 'is_system', 'owner',
    ];

    protected $casts = [
        'variables' => 'array',
        'metadata' => 'array',
        'is_system' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Template $t) {
            if (! $t->id) {
                $t->id = (string) Str::uuid();
            }
            if (! $t->slug) {
                $t->slug = Str::slug($t->name).'-'.substr((string) Str::uuid(), 0, 8);
            }
        });
    }
}
