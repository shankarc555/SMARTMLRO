<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('screening_run_id');
            $table->foreignId('screening_match_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['organization_id', 'screening_run_id', 'created_at'],
                'screening_audit_org_run_idx'
            );
            $table->foreign(
                ['organization_id', 'screening_run_id'],
                'screening_audit_run_org_fk'
            )->references(['organization_id', 'id'])
                ->on('screening_runs')
                ->cascadeOnDelete();
            $table->foreign(
                ['organization_id', 'screening_match_id'],
                'screening_audit_match_org_fk'
            )->references(['organization_id', 'id'])
                ->on('screening_matches')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_audit_logs');
    }
};
