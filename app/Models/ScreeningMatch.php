<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScreeningMatch extends Model
{
    protected $fillable = [
        'organization_id',
        'screening_run_id',
        'category',
        'candidate_name',
        'source_name',
        'source_record_reference',
        'match_type',
        'match_score',
        'evidence_summary',
        'source_as_of',
        'review_status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'match_score' => 'decimal:2',
            'source_as_of' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ScreeningRun::class, 'screening_run_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function complianceCase(): HasOne
    {
        return $this->hasOne(ComplianceCase::class, 'screening_match_id');
    }
}
