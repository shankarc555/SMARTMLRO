<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationProviderConsent extends Model
{
    protected $fillable = [
        'organization_id','service','provider_key','provider_version','scope_hash','scope_statement',
        'terms_reference','terms_version','approved_by','approved_at','revoked_by','revoked_at',
    ];

    protected function casts(): array
    {
        return ['approved_at'=>'datetime','revoked_at'=>'datetime'];
    }

    public function approver(): BelongsTo { return $this->belongsTo(User::class,'approved_by'); }
    public function revoker(): BelongsTo { return $this->belongsTo(User::class,'revoked_by'); }
}
