<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id');
            $table->string('provider_key', 80);
            $table->string('provider_label', 160);
            $table->string('provider_version', 80)->nullable();
            $table->text('scope_statement');
            $table->json('categories');
            $table->string('status', 30)->default('completed');
            $table->string('provider_run_reference', 255)->nullable();
            $table->string('failure_code', 80)->nullable();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id'], 'screening_runs_org_id_unique');
            $table->index(
                ['organization_id', 'customer_id', 'created_at'],
                'screening_runs_org_customer_idx'
            );
            $table->foreign(
                ['organization_id', 'customer_id'],
                'screening_runs_customer_org_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customers')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_runs');
    }
};
