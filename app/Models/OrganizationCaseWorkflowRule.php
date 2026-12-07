<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationCaseWorkflowRule extends Model
{
    protected function casts(): array { return ['review_stages' => 'array']; }

    protected $fillable = ['organization_id', 'case_type', 'default_assignee_id', 'sla_hours', 'escalation_after_hours', 'review_stages'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function defaultAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_assignee_id');
    }
}
