<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycCustomerDocument extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'kyc_customer_id',
        'uploaded_by',
        'verified_by',
        'document_category',
        'original_filename',
        'stored_filename',
        'storage_path',
        'mime_type',
        'file_size',
        'sha256_checksum',
        'encryption_version',
        'verification_status',
        'verified_at',
        'verification_notes',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'encryption_version' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class, 'kyc_customer_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
