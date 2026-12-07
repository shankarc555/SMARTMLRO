<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_document_audit_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('document_id')
                ->constrained('kyc_customer_documents')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('action', 40);
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['organization_id', 'document_id', 'created_at'],
                'kyc_doc_audit_org_doc_idx'
            );

            $table->index(
                ['organization_id', 'action'],
                'kyc_doc_audit_org_action_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_document_audit_logs');
    }
};