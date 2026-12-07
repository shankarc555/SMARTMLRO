<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycRiskMethodologyAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id', 'methodology_id', 'user_id', 'action', 'metadata',
        'ip_address', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }

    public function methodology(): BelongsTo
    {
        return $this->belongsTo(KycRiskMethodology::class, 'methodology_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
