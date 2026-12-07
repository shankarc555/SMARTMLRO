<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('compliance_obligations', function (Blueprint $table) {
            $table->foreignId('policy_id')->nullable()->after('organization_id');
            $table->index(['organization_id','policy_id'],'obligations_policy_org_idx');
            $table->foreign(['organization_id','policy_id'],'obligations_policy_org_fk')
                ->references(['organization_id','id'])->on('compliance_policies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('compliance_obligations', function (Blueprint $table) {
            $table->dropForeign('obligations_policy_org_fk');
            $table->dropIndex('obligations_policy_org_idx');
            $table->dropColumn('policy_id');
        });
    }
};
