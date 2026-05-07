<?php

declare(strict_types=1);

namespace App\Modules\Graph\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Node extends Model
{
    protected $table = 'arkham_graph.nodes';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'label', 'type', 'attributes', 'project_id'];

    protected $casts = ['attributes' => 'array'];

    protected static function booted(): void
    {
        static::creating(function (Node $n) {
            if (! $n->id) {
                $n->id = (string) Str::uuid();
            }
        });
    }
}
