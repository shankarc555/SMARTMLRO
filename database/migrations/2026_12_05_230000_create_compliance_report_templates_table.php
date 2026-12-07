<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_report_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('regulator', 120)->nullable();
            $table->string('framework', 100)->nullable();
            $table->unsignedInteger('version');
            $table->json('fields');
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id'], 'report_templates_org_id_unique');
            $table->unique(['organization_id', 'title', 'version'], 'report_templates_org_title_version_unique');
            $table->index(['organization_id', 'status', 'title'], 'report_templates_org_status_idx');
        });

        Schema::table('regulatory_filings', function (Blueprint $table): void {
            $table->foreignId('report_template_id')->nullable()->after('organization_id');
            $table->unsignedInteger('template_version')->nullable();
            $table->json('report_template_snapshot')->nullable();
            $table->longText('report_data')->nullable();
            $table->index(['organization_id', 'report_template_id'], 'filings_org_template_idx');
            $table->foreign(['organization_id', 'report_template_id'], 'filings_org_template_fk')
                ->references(['organization_id', 'id'])->on('compliance_report_templates')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('regulatory_filings', function (Blueprint $table): void {
            $table->dropForeign('filings_org_template_fk');
            $table->dropIndex('filings_org_template_idx');
            $table->dropColumn(['report_template_id', 'template_version', 'report_template_snapshot', 'report_data']);
        });

        Schema::dropIfExists('compliance_report_templates');
    }
};
