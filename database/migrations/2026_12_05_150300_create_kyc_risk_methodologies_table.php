<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_risk_methodologies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('factor_weights');
            $table->decimal('low_max', 5, 2);
            $table->decimal('medium_max', 5, 2);
            $table->decimal('high_max', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id'], 'kyc_risk_methodologies_org_id_unique');
            $table->unique(['organization_id', 'version'], 'kyc_risk_methodology_version_unique');
            $table->index(['organization_id', 'is_active'], 'kyc_risk_methodology_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_risk_methodologies');
    }
};
