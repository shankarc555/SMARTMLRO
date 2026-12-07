<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_customer_imports', function (Blueprint $table): void {
            $table->foreignId('confirmed_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->unsignedInteger('processed_rows')->default(0)->after('total_rows');
            $table->timestamp('confirmed_at')->nullable()->after('completed_at');
            $table->timestamp('processing_started_at')->nullable()->after('confirmed_at');
            $table->text('processing_error')->nullable()->after('processing_started_at');
            $table->index(['organization_id', 'status', 'processing_started_at'], 'kyc_import_queue_org_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_customer_imports', function (Blueprint $table): void {
            $table->dropIndex('kyc_import_queue_org_status_idx');
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn(['processed_rows', 'confirmed_at', 'processing_started_at', 'processing_error']);
        });
    }
};
