<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id');
            $table->foreignId('screening_match_id')->nullable();
            $table->string('case_reference', 40);
            $table->string('case_type', 50);
            $table->string('title', 255);
            $table->string('priority', 20)->default('standard');
            $table->string('status', 30)->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('final_decision', 40)->nullable();
            $table->text('decision_notes')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id'], 'compliance_cases_org_id_unique');
            $table->unique(['organization_id', 'case_reference'], 'compliance_cases_org_reference_unique');
            $table->unique(['organization_id', 'screening_match_id'], 'compliance_cases_screening_match_unique');
            $table->index(['organization_id', 'status', 'priority'], 'compliance_cases_org_status_idx');

            $table->foreign(
                ['organization_id', 'customer_id'],
                'compliance_cases_customer_org_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customers')
                ->cascadeOnDelete();
            $table->foreign(
                ['organization_id', 'screening_match_id'],
                'compliance_cases_screening_match_org_fk'
            )->references(['organization_id', 'id'])
                ->on('screening_matches')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_cases');
    }
};
