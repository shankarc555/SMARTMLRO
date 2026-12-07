<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('regulatory_filings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('report_type', 120);
            $table->string('regulator', 120)->nullable();
            $table->string('reporting_period', 80)->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 24)->default('draft');
            $table->text('filing_notes')->nullable();
            $table->string('submission_reference', 180)->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('filed_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'id'], 'regulatory_filings_org_id_unique');
            $table->index(['organization_id', 'status', 'due_date'], 'regulatory_filings_org_status_idx');
        });
    }

    public function down(): void { Schema::dropIfExists('regulatory_filings'); }
};
