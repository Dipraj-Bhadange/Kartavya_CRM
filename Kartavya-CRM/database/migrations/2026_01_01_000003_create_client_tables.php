<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->string('client_code', 40);
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Personal
            $table->string('full_name', 180);
            $table->string('gender', 20)->index();
            $table->date('date_of_birth');
            $table->unsignedTinyInteger('age')->nullable()->index();
            $table->unsignedSmallInteger('height_cm')->nullable()->index();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('marital_status', 30)->default('never_married')->index();
            $table->string('profile_photo_path')->nullable();
            $table->string('religion', 80)->nullable()->index();
            $table->string('caste', 100)->nullable()->index();
            $table->string('sub_caste', 100)->nullable()->index();
            $table->string('gotra', 100)->nullable();
            $table->string('manglik_status', 30)->default('unknown')->index();
            $table->string('rashi', 50)->nullable()->index();
            $table->string('nakshatra', 60)->nullable();
            $table->string('birth_time', 20)->nullable();
            $table->string('birth_place', 120)->nullable();
            $table->string('mother_tongue', 60)->nullable();
            $table->string('complexion', 40)->nullable();
            $table->string('diet', 40)->nullable();
            $table->text('about')->nullable();

            // Contact
            $table->string('mobile', 30)->index();
            $table->string('alternate_mobile', 30)->nullable();
            $table->string('email', 190)->nullable()->index();
            $table->text('address')->nullable();
            $table->string('state', 100)->nullable()->index();
            $table->string('district', 100)->nullable()->index();
            $table->string('taluka', 100)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('pincode', 20)->nullable();

            // Workflow
            $table->string('status', 30)->default('active')->index();
            $table->boolean('is_verified')->default(false);
            $table->string('source', 60)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['bureau_id', 'client_code']);
            $table->index(['bureau_id', 'gender', 'status']);
            $table->index(['bureau_id', 'religion', 'caste']);
            $table->index(['bureau_id', 'assigned_staff_id']);
        });

        Schema::create('client_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('category', 30)->default('profile_photo');
            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_private')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('client_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('document_type', 40)->index();
            $table->string('title', 150);
            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bureau_id', 'client_id', 'document_type']);
        });

        Schema::create('client_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('education_level', 60)->index();
            $table->string('degree', 150);
            $table->string('specialization', 150)->nullable();
            $table->string('college', 200)->nullable();
            $table->unsignedSmallInteger('passing_year')->nullable();
            $table->text('additional_qualifications')->nullable();
            $table->boolean('is_highest')->default(false);
            $table->timestamps();

            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('client_occupations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('occupation', 150)->index();
            $table->string('occupation_category', 80)->nullable();
            $table->string('company', 200)->nullable();
            $table->string('designation', 150)->nullable();
            $table->string('job_location', 150)->nullable();
            $table->decimal('annual_income', 14, 2)->nullable()->index();
            $table->string('income_currency', 10)->default('INR');
            $table->string('employment_type', 40)->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('client_families', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->unique()->constrained('clients')->cascadeOnDelete();
            $table->string('father_name', 150)->nullable();
            $table->string('father_occupation', 150)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('mother_occupation', 150)->nullable();
            $table->unsignedTinyInteger('brothers_count')->default(0);
            $table->unsignedTinyInteger('brothers_married')->default(0);
            $table->unsignedTinyInteger('sisters_count')->default(0);
            $table->unsignedTinyInteger('sisters_married')->default(0);
            $table->string('family_type', 40)->nullable();
            $table->string('family_status', 60)->nullable();
            $table->string('family_occupation', 180)->nullable();
            $table->string('native_place', 150)->nullable();
            $table->text('family_details')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('client_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('relationship', 80)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('client_partner_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->unique()->constrained('clients')->cascadeOnDelete();
            $table->unsignedTinyInteger('min_age')->nullable();
            $table->unsignedTinyInteger('max_age')->nullable();
            $table->unsignedSmallInteger('min_height_cm')->nullable();
            $table->unsignedSmallInteger('max_height_cm')->nullable();
            $table->json('preferred_marital_statuses')->nullable();
            $table->json('preferred_religions')->nullable();
            $table->json('preferred_castes')->nullable();
            $table->json('preferred_sub_castes')->nullable();
            $table->json('preferred_educations')->nullable();
            $table->json('preferred_occupations')->nullable();
            $table->decimal('min_annual_income', 14, 2)->nullable();
            $table->decimal('max_annual_income', 14, 2)->nullable();
            $table->json('preferred_states')->nullable();
            $table->json('preferred_districts')->nullable();
            $table->json('preferred_manglik_statuses')->nullable();
            $table->json('preferred_rashis')->nullable();
            $table->string('preferred_diet', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('client_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_confidential')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('client_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('field_changed', 60)->default('status');
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_status_histories');
        Schema::dropIfExists('client_notes');
        Schema::dropIfExists('client_partner_preferences');
        Schema::dropIfExists('client_references');
        Schema::dropIfExists('client_families');
        Schema::dropIfExists('client_occupations');
        Schema::dropIfExists('client_educations');
        Schema::dropIfExists('client_documents');
        Schema::dropIfExists('client_photos');
        Schema::dropIfExists('clients');
    }
};
