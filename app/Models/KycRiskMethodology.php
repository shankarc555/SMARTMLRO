<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycRiskMethodology extends Model
{
    protected $fillable = [
        'organization_id',
        'version',
        'factor_weights',
        'review_intervals',
        'edd_trigger_ratings',
        'low_max',
        'medium_max',
        'high_max',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'factor_weights' => 'array',
            'review_intervals' => 'array',
            'edd_trigger_ratings' => 'array',
            'low_max' => 'decimal:2',
            'medium_max' => 'decimal:2',
            'high_max' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
