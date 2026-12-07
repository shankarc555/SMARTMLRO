<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_customer_review_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('customer_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('rationale')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'customer_id', 'created_at'], 'kyc_customer_review_timeline_idx');
            $table->foreign(['organization_id', 'customer_id'], 'kyc_customer_review_org_customer_fk')
                ->references(['organization_id', 'id'])->on('kyc_customers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_customer_review_logs');
    }
};
