<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycCustomerDraft extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'public_id',
        'data',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'encrypted:array',
            'expires_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
