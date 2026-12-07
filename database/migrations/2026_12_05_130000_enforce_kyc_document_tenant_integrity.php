<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_customers', function (Blueprint $table) {
            $table->unique(
                ['organization_id', 'id'],
                'kyc_customers_org_id_unique'
            );
        });

        Schema::table('kyc_customer_documents', function (Blueprint $table) {
            $table->unique(
                ['organization_id', 'id'],
                'kyc_docs_org_id_unique'
            );

            $table->foreign(
                ['organization_id', 'kyc_customer_id'],
                'kyc_docs_org_customer_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customers')
                ->cascadeOnDelete();
        });

        Schema::table('kyc_document_audit_logs', function (Blueprint $table) {
            $table->foreign(
                ['organization_id', 'document_id'],
                'kyc_doc_audit_org_document_fk'
            )->references(['organization_id', 'id'])
                ->on('kyc_customer_documents')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kyc_document_audit_logs', function (Blueprint $table) {
            $table->dropForeign('kyc_doc_audit_org_document_fk');
        });

        Schema::table('kyc_customer_documents', function (Blueprint $table) {
            $table->dropForeign('kyc_docs_org_customer_fk');
            $table->dropUnique('kyc_docs_org_id_unique');
        });

        Schema::table('kyc_customers', function (Blueprint $table) {
            $table->dropUnique('kyc_customers_org_id_unique');
        });
    }
};
