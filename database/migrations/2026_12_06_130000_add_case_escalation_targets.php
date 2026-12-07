<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_case_workflow_rules', function (Blueprint $table): void {
            $table->unsignedSmallInteger('escalation_after_hours')->nullable()->after('sla_hours');
        });

        Schema::table('compliance_cases', function (Blueprint $table): void {
            $table->timestamp('escalation_due_at')->nullable()->after('due_at');
            $table->index(['organization_id', 'status', 'escalation_due_at'], 'compliance_cases_escalation_due_idx');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_cases', function (Blueprint $table): void {
            $table->dropIndex('compliance_cases_escalation_due_idx');
            $table->dropColumn('escalation_due_at');
        });

        Schema::table('organization_case_workflow_rules', function (Blueprint $table): void {
            $table->dropColumn('escalation_after_hours');
        });
    }
};
