<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreeningAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'screening_run_id',
        'screening_match_id',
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

    public function run(): BelongsTo
    {
        return $this->belongsTo(ScreeningRun::class, 'screening_run_id');
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(ScreeningMatch::class, 'screening_match_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
