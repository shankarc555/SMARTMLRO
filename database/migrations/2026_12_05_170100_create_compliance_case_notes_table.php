<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_case_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('case_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note_type', 30)->default('investigation');
            $table->text('body');
            $table->timestamps();

            $table->index(['organization_id', 'case_id', 'created_at'], 'case_notes_org_case_idx');
            $table->foreign(
                ['organization_id', 'case_id'],
                'case_notes_case_org_fk'
            )->references(['organization_id', 'id'])
                ->on('compliance_cases')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_case_notes');
    }
};
