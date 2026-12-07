<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationSubscription extends Model
{
    protected $fillable=['organization_id','plan_code','status','seat_limit','features','period_starts_at','period_ends_at','past_due_grace_days','billing_customer_reference','admin_notes','updated_by'];
    protected function casts():array{return ['features'=>'array','period_starts_at'=>'date','period_ends_at'=>'date'];}
    public function organization():BelongsTo{return $this->belongsTo(Organization::class);}
    public function updater():BelongsTo{return $this->belongsTo(User::class,'updated_by');}
}
