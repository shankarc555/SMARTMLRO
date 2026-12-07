<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KycRiskAssessment extends Model
{
    protected $fillable = [
        'organization_id',
        'customer_id',
        'version',
        'methodology_version',
        'proposed_rating',
        'risk_score',
        'final_rating',
        'factors',
        'rationale',
        'status',
        'review_notes',
        'created_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'risk_score' => 'decimal:2',
            'factors' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function eddTasks(): HasMany
    {
        return $this->hasMany(KycEddTask::class, 'assessment_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(KycRiskAuditLog::class, 'assessment_id');
    }
}
