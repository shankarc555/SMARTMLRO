<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_risk_assessments', function (Blueprint $table) {
            $table->decimal('risk_score', 5, 2)->nullable()->after('proposed_rating');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_risk_assessments', function (Blueprint $table) {
            $table->dropColumn('risk_score');
        });
    }
};
