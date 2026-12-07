<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_risk_methodologies', function (Blueprint $table): void {
            $table->json('edd_trigger_ratings')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kyc_risk_methodologies', function (Blueprint $table): void {
            $table->dropColumn('edd_trigger_ratings');
        });
    }
};
