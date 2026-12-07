<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screening_runs', function (Blueprint $table): void {
            $table->json('subject_fields')->nullable()->after('categories');
            $table->char('subject_fingerprint', 64)->nullable()->after('subject_fields');
        });
    }

    public function down(): void
    {
        Schema::table('screening_runs', function (Blueprint $table): void {
            $table->dropColumn(['subject_fields', 'subject_fingerprint']);
        });
    }
};
