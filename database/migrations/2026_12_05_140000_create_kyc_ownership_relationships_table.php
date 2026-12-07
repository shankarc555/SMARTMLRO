<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_ownership_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owned_customer_id');
            $table->foreignId('owner_customer_id');
            $table->string('relationship_type', 40);
            $table->decimal('ownership_percentage', 7, 4)->nullable();
            $table->text('control_description')->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->text('verification_notes')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'id'],
                'kyc_ownership_org_id_unique'
            );
            $table->unique(
                ['organization_id', 'owned_customer_id', 'owner_customer_id'],
                'kyc_ownership_pair_unique'
            );
            $table->index(
                ['organization_id', 'owned_customer_id', 'status'],
                'kyc_ownership_org_owned_idx'
            );
            $table->index(
                ['organization_id', 'owner_customer_id'],
                'kyc_ownership_org_owner_idx'
            );

            $table->foreign(
                ['organization_id', 'owned_customer_id'],
                'kyc_ownership_owned_customer_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customers')
                ->cascadeOnDelete();

            $table->foreign(
                ['organization_id', 'owner_customer_id'],
                'kyc_ownership_owner_customer_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customers')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_ownership_relationships');
    }
};
