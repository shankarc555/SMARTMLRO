<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_edd_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id');
            $table->string('category', 50);
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('open');
            $table->date('due_date')->nullable();
            $table->text('evidence_notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id'], 'kyc_edd_tasks_org_id_unique');
            $table->index(
                ['organization_id', 'assessment_id', 'status'],
                'kyc_edd_org_assessment_status_idx'
            );
            $table->foreign(
                ['organization_id', 'assessment_id'],
                'kyc_edd_assessment_org_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_risk_assessments')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_edd_tasks');
    }
};
