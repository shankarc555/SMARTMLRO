<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('regulatory_filings', function (Blueprint $table): void {
            $table->text('decision_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('regulatory_filings', function (Blueprint $table): void {
            $table->dropColumn('decision_notes');
        });
    }
};
