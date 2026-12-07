<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycRiskAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'assessment_id',
        'edd_task_id',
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

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(KycRiskAssessment::class, 'assessment_id');
    }

    public function eddTask(): BelongsTo
    {
        return $this->belongsTo(KycEddTask::class, 'edd_task_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
