<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompliancePolicy extends Model
{
    protected $fillable = ['organization_id','title','policy_type','version','content','status','owner_id','effective_date','review_due_at','approved_by','approved_at'];
    protected function casts(): array { return ['effective_date'=>'date','review_due_at'=>'date','approved_at'=>'datetime']; }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
