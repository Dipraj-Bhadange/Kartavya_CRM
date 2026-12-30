<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->string('email', 190)->index();
            $table->string('phone', 30)->nullable();
            $table->string('role', 60);
            $table->string('designation', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'email']);
        });

        Schema::create('success_stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->string('couple_names', 200);
            $table->foreignId('bride_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('groom_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('city', 120)->nullable();
            $table->date('wedding_date')->nullable();
            $table->unsignedInteger('match_duration_days')->default(0);
            $table->text('quote');
            $table->foreignId('handled_by_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('published')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bureau_id', 'published']);
        });

        Schema::create('contact_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 190)->index();
            $table->string('phone', 30)->nullable();
            $table->string('subject', 200);
            $table->text('message');
            $table->string('status', 30)->default('new')->index();
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 60);
            $table->string('event_id', 190);
            $table->string('event_type', 100)->nullable();
            $table->string('payload_hash', 64)->nullable();
            $table->timestamp('processed_at')->useCurrent();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });

        Schema::table('client_documents', function (Blueprint $table) {
            $table->string('verification_status', 30)->default('pending')->after('is_verified')->index();
            $table->text('rejection_reason')->nullable()->after('verified_at');
        });

        Schema::table('client_references', function (Blueprint $table) {
            $table->string('city', 100)->nullable()->after('address');
            $table->string('status', 30)->default('pending')->after('notes')->index();
            $table->foreignId('verified_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('client_references', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn(['city', 'status', 'verified_by', 'checked_at']);
        });

        Schema::table('client_documents', function (Blueprint $table) {
            $table->dropColumn(['verification_status', 'rejection_reason']);
        });

        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('contact_inquiries');
        Schema::dropIfExists('success_stories');
        Schema::dropIfExists('staff_invitations');
    }
};
