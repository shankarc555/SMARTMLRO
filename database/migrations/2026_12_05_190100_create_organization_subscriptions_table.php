<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('organization_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('plan_code', 80);
            $table->string('status', 24)->default('trialing');
            $table->unsignedInteger('seat_limit')->nullable();
            $table->date('period_starts_at')->nullable();
            $table->date('period_ends_at')->nullable();
            $table->string('billing_customer_reference', 180)->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status','period_ends_at']);
        });
        Schema::create('platform_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id','created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('platform_audit_logs'); Schema::dropIfExists('organization_subscriptions'); }
};
