<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_case_workflow_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('case_type', 50);
            $table->foreignId('default_assignee_id')->nullable();
            $table->unsignedSmallInteger('sla_hours')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'case_type'], 'org_case_workflow_type_unique');
            $table->index(['organization_id', 'default_assignee_id'], 'org_case_workflow_assignee_idx');
            $table->foreign(['organization_id', 'default_assignee_id'], 'org_case_workflow_member_fk')
                ->references(['organization_id', 'user_id'])
                ->on('organization_user')
                ->restrictOnDelete();
        });

        Schema::table('compliance_cases', function (Blueprint $table): void {
            $table->timestamp('due_at')->nullable()->after('closed_at');
            $table->index(['organization_id', 'status', 'due_at'], 'compliance_cases_org_due_idx');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_cases', function (Blueprint $table): void {
            $table->dropIndex('compliance_cases_org_due_idx');
            $table->dropColumn('due_at');
        });
        Schema::dropIfExists('organization_case_workflow_rules');
    }
};
