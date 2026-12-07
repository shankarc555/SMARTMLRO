<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycCustomerImport extends Model
{
    protected $fillable = [
        'organization_id','created_by','confirmed_by','status','file_type','storage_path','column_mapping',
        'total_rows','processed_rows','imported_rows','failed_rows','row_errors','expires_at','completed_at',
        'confirmed_at','processing_started_at','processing_error',
    ];

    protected function casts(): array
    {
        return [
            'column_mapping' => 'array',
            'row_errors' => 'array',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'processing_started_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
