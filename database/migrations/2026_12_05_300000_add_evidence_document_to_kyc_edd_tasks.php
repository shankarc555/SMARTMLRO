<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_edd_tasks', function (Blueprint $table): void {
            $table->unsignedBigInteger('evidence_document_id')->nullable()->after('evidence_notes');
            $table->index(['organization_id', 'evidence_document_id'], 'kyc_edd_evidence_idx');
            $table->foreign(
                ['organization_id', 'evidence_document_id'],
                'kyc_edd_evidence_document_org_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customer_documents');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_edd_tasks', function (Blueprint $table): void {
            $table->dropForeign('kyc_edd_evidence_document_org_fk');
            $table->dropIndex('kyc_edd_evidence_idx');
            $table->dropColumn('evidence_document_id');
        });
    }
};
