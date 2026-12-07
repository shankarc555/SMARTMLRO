<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();

            $table->string('customer_reference', 30);
            $table->string('customer_type', 20);
            $table->string('legal_name');
            $table->string('trading_name')->nullable();

            $table->date('date_of_birth')->nullable();
            $table->date('incorporation_date')->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('country_of_incorporation', 100)->nullable();

            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();

            $table->string('id_document_type', 50)->nullable();
            $table->text('id_number')->nullable();
            $table->date('id_expiry_date')->nullable();

            $table->string('kyc_status', 30)->default('pending');
            $table->string('risk_rating', 20)->default('pending');

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->foreignId('assigned_to')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'customer_reference']);
            $table->index(['organization_id', 'kyc_status']);
            $table->index(['organization_id', 'risk_rating']);
            $table->index(['organization_id', 'customer_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_customers');
    }
};