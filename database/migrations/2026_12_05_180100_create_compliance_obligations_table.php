<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('compliance_obligations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('framework', 100)->nullable();
            $table->string('reference', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 24)->default('not_started');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->text('evidence_notes')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'id'], 'compliance_obligations_org_id_unique');
            $table->index(['organization_id', 'status', 'due_date'], 'compliance_obligations_org_status_idx');
        });
    }

    public function down(): void { Schema::dropIfExists('compliance_obligations'); }
};
