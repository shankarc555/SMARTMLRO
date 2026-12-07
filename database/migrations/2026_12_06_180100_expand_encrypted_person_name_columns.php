<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_customers', function (Blueprint $table): void {
            $table->text('given_name')->nullable()->change();
            $table->text('middle_name')->nullable()->change();
            $table->text('family_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('kyc_customers', function (Blueprint $table): void {
            $table->string('given_name', 255)->nullable()->change();
            $table->string('middle_name', 255)->nullable()->change();
            $table->string('family_name', 255)->nullable()->change();
        });
    }
};
