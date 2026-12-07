<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_provider_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('service', 40);
            $table->string('provider_key', 100);
            $table->string('provider_version', 100)->nullable();
            $table->char('scope_hash', 64);
            $table->text('scope_statement');
            $table->string('terms_reference', 255);
            $table->string('terms_version', 120);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id','service','provider_key','provider_version','revoked_at'], 'provider_consent_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_provider_consents');
    }
};
