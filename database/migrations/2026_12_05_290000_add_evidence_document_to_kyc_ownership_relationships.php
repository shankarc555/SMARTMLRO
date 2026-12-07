<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_customer_documents', function (Blueprint $table): void {
            $table->unique(
                ['organization_id', 'kyc_customer_id', 'id'],
                'kyc_docs_org_customer_id_unique'
            );
        });

        Schema::table('kyc_ownership_relationships', function (Blueprint $table): void {
            $table->unique(
                ['organization_id', 'owned_customer_id', 'id'],
                'kyc_ownership_org_owned_id_unique'
            );
            $table->unsignedBigInteger('evidence_document_id')->nullable()->after('control_description');
            $table->index(
                ['organization_id', 'owned_customer_id', 'evidence_document_id'],
                'kyc_ownership_evidence_idx'
            );
            $table->foreign(
                ['organization_id', 'owned_customer_id', 'evidence_document_id'],
                'kyc_ownership_evidence_document_fk'
            )->references(['organization_id', 'kyc_customer_id', 'id'])
                ->on('kyc_customer_documents');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_ownership_relationships', function (Blueprint $table): void {
            $table->dropForeign('kyc_ownership_evidence_document_fk');
            $table->dropIndex('kyc_ownership_evidence_idx');
            $table->dropColumn('evidence_document_id');
            $table->dropUnique('kyc_ownership_org_owned_id_unique');
        });

        Schema::table('kyc_customer_documents', function (Blueprint $table): void {
            $table->dropUnique('kyc_docs_org_customer_id_unique');
        });
    }
};
