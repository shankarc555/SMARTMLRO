<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_escalation_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('case_id');
            $table->unsignedBigInteger('recipient_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'case_id', 'recipient_id'], 'case_escalation_alert_once_unique');
            $table->index(['organization_id', 'recipient_id', 'read_at', 'created_at'], 'case_escalation_alert_inbox_idx');
            $table->foreign(['organization_id', 'case_id'], 'case_escalation_alert_case_org_fk')
                ->references(['organization_id', 'id'])->on('compliance_cases')->cascadeOnDelete();
            $table->foreign(['organization_id', 'recipient_id'], 'case_escalation_alert_member_org_fk')
                ->references(['organization_id', 'user_id'])->on('organization_user')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_escalation_alerts');
    }
};
