<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_risk_methodologies', function (Blueprint $table): void {
            $table->json('review_intervals')->nullable();
        });

        Schema::table('kyc_customers', function (Blueprint $table): void {
            $table->date('next_review_due_at')->nullable()->after('risk_rating');
            $table->index(['organization_id', 'next_review_due_at'], 'kyc_customers_review_due_idx');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_customers', function (Blueprint $table): void {
            $table->dropIndex('kyc_customers_review_due_idx');
            $table->dropColumn('next_review_due_at');
        });

        Schema::table('kyc_risk_methodologies', function (Blueprint $table): void {
            $table->dropColumn('review_intervals');
        });
    }
};
