<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_case_copilot_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('case_id');
            $table->string('provider_key', 80);
            $table->string('provider_version', 80)->nullable();
            $table->json('context_snapshot');
            $table->text('draft_summary');
            $table->string('status', 20)->default('generated');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id'], 'case_copilot_drafts_org_id_unique');
            $table->index(['organization_id', 'case_id', 'created_at'], 'case_copilot_drafts_org_case_idx');
            $table->foreign(['organization_id', 'case_id'], 'case_copilot_drafts_case_org_fk')
                ->references(['organization_id', 'id'])->on('compliance_cases')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_case_copilot_drafts');
    }
};
