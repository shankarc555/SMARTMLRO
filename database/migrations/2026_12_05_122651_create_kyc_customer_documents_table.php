<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_customer_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('kyc_customer_id')
                ->constrained('kyc_customers')
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('document_category', 60);
            $table->string('original_filename');
            $table->string('stored_filename', 100)->unique();
            $table->string('storage_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->char('sha256_checksum', 64);

            $table->string('verification_status', 30)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(
                ['organization_id', 'kyc_customer_id'],
                'kyc_docs_org_customer_idx'
            );

            $table->index(
                ['organization_id', 'verification_status'],
                'kyc_docs_org_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_customer_documents');
    }
};