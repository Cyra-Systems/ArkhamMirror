<?php

declare(strict_types=1);

namespace App\Modules\Ach\Models;

use App\Modules\Ach\Enums\EvidenceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Evidence extends Model
{
    protected $table = 'arkham_ach.evidence';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'matrix_id',
        'description',
        'source',
        'evidence_type',
        'credibility',
        'relevance',
        'row_index',
        'author',
        'document_ids',
        'notes',
    ];

    protected $casts = [
        'evidence_type' => EvidenceType::class,
        'credibility' => 'float',
        'relevance' => 'float',
        'row_index' => 'integer',
        'document_ids' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Evidence $e) {
            if (! $e->id) {
                $e->id = (string) Str::uuid();
            }
            $e->credibility ??= 1.0;
            $e->relevance ??= 1.0;
            $e->evidence_type ??= EvidenceType::Fact;
        });
    }

    public function matrix(): BelongsTo
    {
        return $this->belongsTo(Matrix::class, 'matrix_id');
    }
}
