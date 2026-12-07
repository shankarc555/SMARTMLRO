<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('legal_name')->nullable();
            $table->char('country_code', 2)->default('AE');
            $table->string('regulatory_framework')->nullable();
            $table->string('entity_type')->nullable();
            $table->string('status', 20)->default('active');
            $table->json('settings')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'country_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
