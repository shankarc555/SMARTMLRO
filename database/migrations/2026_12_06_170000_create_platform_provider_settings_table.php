<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_provider_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('screening_provider', 80);
            $table->boolean('screening_external_data_approved')->default(false);
            $table->string('screening_api_key_mode', 16)->default('environment');
            $table->longText('screening_api_key_ciphertext')->nullable();
            $table->decimal('screening_match_threshold', 4, 3)->default(0.700);
            $table->unsignedSmallInteger('screening_match_limit')->default(5);
            $table->string('screening_terms_reference', 255)->nullable();
            $table->string('screening_terms_version', 120)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_provider_settings');
    }
};
