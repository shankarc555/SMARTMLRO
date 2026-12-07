<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_custom_roles', function (Blueprint $table) {
            $table->dropIndex('organization_custom_roles_organization_id_name_index');
            $table->unique(['organization_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('organization_custom_roles', function (Blueprint $table) {
            $table->dropUnique('organization_custom_roles_organization_id_name_unique');
            $table->index(['organization_id', 'name']);
        });
    }
};
