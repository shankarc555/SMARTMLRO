<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycCustomerReviewLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id', 'customer_id', 'user_id', 'action',
        'from_status', 'to_status', 'rationale', 'created_at',
    ];

    protected function casts(): array
    {
        return ['rationale' => 'encrypted', 'created_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(KycCustomer::class, 'customer_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
