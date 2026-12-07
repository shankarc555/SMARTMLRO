<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplianceCase extends Model
{
    protected $fillable = [
        'organization_id',
        'customer_id',
        'screening_match_id',
        'case_reference',
        'case_type',
        'title',
        'priority',
        'status',
        'assigned_to',
        'opened_by',
        'final_decision',
        'decision_notes',
        'decided_by',
        'decided_at',
        'closed_at',
        'due_at',
        'escalation_due_at',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'closed_at' => 'datetime',
            'due_at' => 'datetime',
            'escalation_due_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class);
    }

    public function screeningMatch(): BelongsTo
    {
        return $this->belongsTo(ScreeningMatch::class, 'screening_match_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ComplianceCaseNote::class, 'case_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ComplianceCaseAuditLog::class, 'case_id');
    }

    public function copilotDrafts(): HasMany
    {
        return $this->hasMany(ComplianceCaseCopilotDraft::class, 'case_id');
    }

    public function workflowStages(): HasMany
    {
        return $this->hasMany(ComplianceCaseWorkflowStage::class, 'case_id')->orderBy('step_order');
    }
}
