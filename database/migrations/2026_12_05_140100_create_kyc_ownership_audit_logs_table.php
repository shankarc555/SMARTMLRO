<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_ownership_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('relationship_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['organization_id', 'relationship_id', 'created_at'],
                'kyc_ownership_audit_org_rel_idx'
            );

            $table->foreign(
                ['organization_id', 'relationship_id'],
                'kyc_ownership_audit_org_rel_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_ownership_relationships')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_ownership_audit_logs');
    }
};
