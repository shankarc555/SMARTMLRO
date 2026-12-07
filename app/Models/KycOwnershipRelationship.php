<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycOwnershipRelationship extends Model
{
    protected $fillable = [
        'organization_id',
        'owned_customer_id',
        'owner_customer_id',
        'relationship_type',
        'ownership_percentage',
        'control_description',
        'evidence_document_id',
        'verification_status',
        'verification_notes',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'ownership_percentage' => 'decimal:4',
            'reviewed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function ownedCustomer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class, 'owned_customer_id');
    }

    public function ownerCustomer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class, 'owner_customer_id')->withTrashed();
    }

    public function evidenceDocument(): BelongsTo
    {
        return $this->belongsTo(KycCustomerDocument::class, 'evidence_document_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
