<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_case_workflow_rules', function (Blueprint $table): void {
            $table->json('review_stages')->nullable()->after('escalation_after_hours');
        });

        Schema::create('compliance_case_workflow_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('case_id');
            $table->unsignedTinyInteger('step_order');
            $table->string('title', 100);
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedSmallInteger('target_hours')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'case_id', 'step_order'], 'case_workflow_stage_order_unique');
            $table->index(['organization_id', 'status', 'due_at'], 'case_workflow_stage_queue_idx');
            $table->foreign(['organization_id', 'case_id'], 'case_workflow_stage_case_fk')
                ->references(['organization_id', 'id'])->on('compliance_cases')->cascadeOnDelete();
            $table->foreign(['organization_id', 'assigned_to'], 'case_workflow_stage_assignee_fk')
                ->references(['organization_id', 'user_id'])->on('organization_user')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_case_workflow_stages');
        Schema::table('organization_case_workflow_rules', function (Blueprint $table): void {
            $table->dropColumn('review_stages');
        });
    }
};
