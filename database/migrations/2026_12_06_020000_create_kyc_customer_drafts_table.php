<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_customer_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('public_id')->unique();
            $table->longText('data');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->foreign(['organization_id', 'user_id'], 'kyc_customer_draft_org_user_fk')
                ->references(['organization_id', 'user_id'])
                ->on('organization_user')
                ->cascadeOnDelete();
            $table->index(['organization_id', 'user_id', 'updated_at'], 'kyc_customer_draft_owner_idx');
            $table->index('expires_at', 'kyc_customer_draft_expiry_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_customer_drafts');
    }
};
