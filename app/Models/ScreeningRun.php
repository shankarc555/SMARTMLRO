<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreeningRun extends Model
{
    protected $fillable = [
        'organization_id',
        'customer_id',
        'provider_key',
        'provider_label',
        'provider_version',
        'scope_statement',
        'categories',
        'subject_fields',
        'subject_fingerprint',
        'status',
        'provider_run_reference',
        'failure_code',
        'initiated_by',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'subject_fields' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class);
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ScreeningMatch::class, 'screening_run_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ScreeningAuditLog::class, 'screening_run_id');
    }
}
