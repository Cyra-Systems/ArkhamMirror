<?php

declare(strict_types=1);

namespace App\Modules\Graph\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Edge extends Model
{
    protected $table = 'arkham_graph.edges';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'source_id', 'target_id', 'type', 'weight', 'attributes', 'project_id',
    ];

    protected $casts = ['attributes' => 'array', 'weight' => 'float'];

    protected static function booted(): void
    {
        static::creating(function (Edge $e) {
            if (! $e->id) {
                $e->id = (string) Str::uuid();
            }
        });
    }
}
