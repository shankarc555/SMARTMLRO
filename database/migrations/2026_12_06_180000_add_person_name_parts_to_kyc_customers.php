<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_customers', function (Blueprint $table): void {
            $table->text('given_name')->nullable()->after('legal_name');
            $table->text('middle_name')->nullable()->after('given_name');
            $table->text('family_name')->nullable()->after('middle_name');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_customers', function (Blueprint $table): void {
            $table->dropColumn(['given_name', 'middle_name', 'family_name']);
        });
    }
};
