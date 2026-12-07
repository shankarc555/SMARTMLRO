<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KycCustomer extends Model
{
    use SoftDeletes;

    protected $table = 'kyc_customers';

    protected $fillable = [
        'organization_id',
        'customer_reference',
        'customer_type',
        'legal_name',
        'given_name',
        'middle_name',
        'family_name',
        'trading_name',
        'date_of_birth',
        'incorporation_date',
        'nationality',
        'country_of_incorporation',
        'email',
        'phone',
        'id_document_type',
        'id_number',
        'id_expiry_date',
        'kyc_status',
        'risk_rating',
        'next_review_due_at',
        'notes',
        'created_by',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'given_name' => 'encrypted',
            'middle_name' => 'encrypted',
            'family_name' => 'encrypted',
            'next_review_due_at' => 'date',
            'incorporation_date' => 'date',
            'id_expiry_date' => 'date',
            'id_number' => 'encrypted',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function ownershipRelationships(): HasMany
    {
        return $this->hasMany(KycOwnershipRelationship::class, 'owned_customer_id');
    }

    public function ownedEntities(): HasMany
    {
        return $this->hasMany(KycOwnershipRelationship::class, 'owner_customer_id');
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(KycRiskAssessment::class, 'customer_id');
    }

    public function screeningRuns(): HasMany
    {
        return $this->hasMany(ScreeningRun::class, 'customer_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(KycCustomerAuditLog::class, 'customer_id');
    }

    public function reviewLogs(): HasMany
    {
        return $this->hasMany(KycCustomerReviewLog::class, 'customer_id');
    }
}
