<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycEddTask extends Model
{
    protected $fillable = [
        'organization_id',
        'assessment_id',
        'category',
        'title',
        'description',
        'status',
        'due_date',
        'evidence_notes',
        'evidence_document_id',
        'assigned_to',
        'created_by',
        'updated_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(KycRiskAssessment::class, 'assessment_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function evidenceDocument(): BelongsTo
    {
        return $this->belongsTo(KycCustomerDocument::class, 'evidence_document_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
