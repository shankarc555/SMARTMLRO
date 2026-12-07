<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_risk_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id');
            $table->foreignId('edd_task_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['organization_id', 'assessment_id', 'created_at'],
                'kyc_risk_audit_org_assessment_idx'
            );
            $table->foreign(
                ['organization_id', 'assessment_id'],
                'kyc_risk_audit_assessment_org_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_risk_assessments')
                ->cascadeOnDelete();
            $table->foreign(
                ['organization_id', 'edd_task_id'],
                'kyc_risk_audit_edd_org_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_edd_tasks')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_risk_audit_logs');
    }
};
