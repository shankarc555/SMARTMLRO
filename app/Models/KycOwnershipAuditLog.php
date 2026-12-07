<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycOwnershipAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'relationship_id',
        'user_id',
        'action',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function relationship(): BelongsTo
    {
        return $this->belongsTo(KycOwnershipRelationship::class, 'relationship_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
