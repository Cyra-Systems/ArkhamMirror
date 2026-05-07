<?php

declare(strict_types=1);

namespace App\Modules\Provenance\Models;

use Illuminate\Database\Eloquent\Model;

class LineageEvent extends Model
{
    protected $table = 'arkham_provenance.lineage';

    public $timestamps = false;

    protected $fillable = [
        'subject_type', 'subject_id', 'event_type',
        'inputs', 'outputs', 'actor', 'source', 'metadata', 'occurred_at',
    ];

    protected $casts = [
        'inputs' => 'array',
        'outputs' => 'array',
        'metadata' => 'array',
        'occurred_at' => 'datetime',
    ];
}
