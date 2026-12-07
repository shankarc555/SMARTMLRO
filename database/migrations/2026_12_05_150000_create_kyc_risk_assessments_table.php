<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id');
            $table->unsignedInteger('version');
            $table->string('methodology_version', 40)->default('structured-v1');
            $table->string('proposed_rating', 20);
            $table->string('final_rating', 20)->nullable();
            $table->json('factors');
            $table->text('rationale');
            $table->string('status', 30)->default('pending_mlro');
            $table->text('review_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'id'],
                'kyc_risk_assessments_org_id_unique'
            );
            $table->unique(
                ['organization_id', 'customer_id', 'version'],
                'kyc_risk_customer_version_unique'
            );
            $table->index(
                ['organization_id', 'customer_id', 'status'],
                'kyc_risk_org_customer_status_idx'
            );
            $table->foreign(
                ['organization_id', 'customer_id'],
                'kyc_risk_customer_org_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customers')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_risk_assessments');
    }
};
