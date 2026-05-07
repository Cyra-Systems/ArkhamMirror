<?php

declare(strict_types=1);

namespace App\Modules\Letters\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Letter extends Model
{
    protected $table = 'arkham_letters.letters';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'subject', 'recipient', 'body',
        'template_id', 'export_id', 'project_id',
        'status', 'sender', 'sent_at',
    ];

    protected $casts = ['sent_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (Letter $l) {
            if (! $l->id) {
                $l->id = (string) Str::uuid();
            }
        });
    }
}
