<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->string('criterion_key', 60);
            $table->string('label', 100);
            $table->decimal('weight', 6, 2)->default(5.00);
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_mandatory')->default(false);
            $table->json('config')->nullable();
            $table->timestamps();

            $table->unique(['bureau_id', 'criterion_key']);
        });

        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('primary_client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('candidate_client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('match_type', 20)->default('automatic');
            $table->decimal('compatibility_score', 5, 2)->default(0)->index();
            $table->json('matched_criteria')->nullable();
            $table->json('unmatched_criteria')->nullable();
            $table->text('explanation')->nullable();
            $table->string('status', 30)->default('suggested')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['bureau_id', 'primary_client_id', 'candidate_client_id'], 'matches_unique_pair');
            $table->index(['bureau_id', 'status', 'compatibility_score']);
        });

        Schema::create('match_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('from_client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('to_client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('pending')->index();
            $table->text('message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bureau_id', 'status']);
        });

        Schema::create('match_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('match_proposal_id')->constrained('match_proposals')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('response', 30);
            $table->text('remarks')->nullable();
            $table->timestamp('responded_at')->useCurrent();
            $table->timestamps();

            $table->index(['bureau_id', 'match_proposal_id']);
        });

        Schema::create('match_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('match_proposal_id')->nullable()->constrained('match_proposals')->nullOnDelete();
            $table->string('title', 150);
            $table->timestamp('scheduled_at')->index();
            $table->string('mode', 30)->default('in_person');
            $table->string('location')->nullable();
            $table->string('meeting_link')->nullable();
            $table->string('status', 30)->default('scheduled')->index();
            $table->foreignId('scheduled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('agenda')->nullable();
            $table->text('outcome_notes')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'status', 'scheduled_at']);
        });

        Schema::create('match_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('match_id')->constrained('matches')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'match_id']);
        });

        Schema::create('shortlisted_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('shortlisted_client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('match_id')->nullable()->constrained('matches')->nullOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['bureau_id', 'client_id', 'shortlisted_client_id'], 'shortlisted_unique_pair');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlisted_profiles');
        Schema::dropIfExists('match_history');
        Schema::dropIfExists('match_meetings');
        Schema::dropIfExists('match_responses');
        Schema::dropIfExists('match_proposals');
        Schema::dropIfExists('matches');
        Schema::dropIfExists('match_criteria');
    }
};
