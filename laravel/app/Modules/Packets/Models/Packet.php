<?php

declare(strict_types=1);

namespace App\Modules\Packets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Packet extends Model
{
    protected $table = 'arkham_packets.packets';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'name', 'items', 'export_id',
        'project_id', 'status', 'owner',
    ];

    protected $casts = ['items' => 'array'];

    protected static function booted(): void
    {
        static::creating(function (Packet $p) {
            if (! $p->id) {
                $p->id = (string) Str::uuid();
            }
        });
    }
}
