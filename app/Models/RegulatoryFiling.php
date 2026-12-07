<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulatoryFiling extends Model
{
    protected $fillable = ['organization_id','report_template_id','template_version','report_template_snapshot','report_data','report_type','regulator','reporting_period','due_date','status','filing_notes','decision_notes','submission_reference','prepared_by','approved_by','approved_at','filed_at'];
    protected function casts(): array { return ['report_template_snapshot'=>'array','report_data'=>'encrypted:array','due_date'=>'date','approved_at'=>'datetime','filed_at'=>'datetime']; }
    public function preparer(): BelongsTo { return $this->belongsTo(User::class, 'prepared_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function template(): BelongsTo { return $this->belongsTo(ComplianceReportTemplate::class, 'report_template_id'); }
}
