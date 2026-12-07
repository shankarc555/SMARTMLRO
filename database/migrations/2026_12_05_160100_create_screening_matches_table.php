<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('screening_run_id');
            $table->string('category', 30);
            $table->text('candidate_name');
            $table->string('source_name', 255);
            $table->string('source_record_reference', 255)->nullable();
            $table->string('match_type', 80)->nullable();
            $table->decimal('match_score', 5, 2)->nullable();
            $table->text('evidence_summary')->nullable();
            $table->date('source_as_of')->nullable();
            $table->string('review_status', 30)->default('pending');
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'id'], 'screening_matches_org_id_unique');
            $table->index(
                ['organization_id', 'review_status', 'category'],
                'screening_matches_org_review_idx'
            );
            $table->foreign(
                ['organization_id', 'screening_run_id'],
                'screening_matches_run_org_fk'
            )->references(['organization_id', 'id'])
                ->on('screening_runs')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_matches');
    }
};
