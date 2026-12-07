<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('compliance_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('policy_type', 60);
            $table->unsignedInteger('version')->default(1);
            $table->longText('content');
            $table->string('status', 20)->default('draft');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('effective_date')->nullable();
            $table->date('review_due_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'id'], 'compliance_policies_org_id_unique');
            $table->index(['organization_id', 'status', 'review_due_at'], 'compliance_policies_org_status_idx');
        });
    }

    public function down(): void { Schema::dropIfExists('compliance_policies'); }
};
