<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplianceObligation extends Model
{
    protected $fillable = ['organization_id','policy_id','title','framework','reference','description','status','owner_id','due_date','evidence_notes','completed_by','completed_at'];
    protected function casts(): array { return ['due_date'=>'date','completed_at'=>'datetime']; }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function policy(): BelongsTo { return $this->belongsTo(CompliancePolicy::class); }
    public function completer(): BelongsTo { return $this->belongsTo(User::class, 'completed_by'); }
}
