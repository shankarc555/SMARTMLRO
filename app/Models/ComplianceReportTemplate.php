<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplianceReportTemplate extends Model
{
    protected $fillable = [
        'organization_id',
        'title',
        'regulator',
        'framework',
        'version',
        'fields',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return ['fields' => 'array', 'approved_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function filings(): HasMany
    {
        return $this->hasMany(RegulatoryFiling::class, 'report_template_id');
    }
}
