<?php

declare(strict_types=1);

namespace App\Modules\Anomalies\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Anomaly extends Model
{
    protected $table = 'arkham_anomalies.anomalies';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'type', 'score', 'description',
        'subject', 'evidence_ids', 'status', 'project_id',
    ];

    protected $casts = ['subject' => 'array', 'evidence_ids' => 'array', 'score' => 'float'];

    protected static function booted(): void
    {
        static::creating(function (Anomaly $a) {
            if (! $a->id) {
                $a->id = (string) Str::uuid();
            }
        });
    }
}
