<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bureaus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 20)->unique();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('alternate_phone', 30)->nullable();
            $table->string('website')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->default('India');
            $table->string('pincode', 20)->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->string('registration_number', 50)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->string('currency', 10)->default('INR');
            $table->string('status', 30)->default('active')->index();
            $table->unsignedBigInteger('owner_id')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bureau_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->string('group', 60)->default('general')->index();
            $table->string('key', 100);
            $table->json('value')->nullable();
            $table->string('type', 30)->default('json');
            $table->timestamps();

            $table->unique(['bureau_id', 'key']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('bureau_id')->nullable()->after('id')->constrained('bureaus')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('email')->index();
            $table->string('designation', 100)->nullable()->after('phone');
            $table->string('avatar_path')->nullable()->after('designation');
            $table->string('timezone', 64)->default('Asia/Kolkata')->after('avatar_path');
            $table->boolean('is_active')->default(true)->after('timezone')->index();
            $table->boolean('is_super_admin')->default(false)->after('is_active')->index();
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes();

            $table->index(['bureau_id', 'is_active']);
        });

        Schema::table('bureaus', function (Blueprint $table) {
            $table->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('bureau_id')->nullable()->constrained('bureaus')->cascadeOnDelete();
            $table->string('identifier', 190)->index();
            $table->string('channel', 20)->default('sms');
            $table->string('purpose', 50)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->nullable()->constrained('bureaus')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('display_name', 150);
            $table->string('guard_name', 50)->default('web');
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['bureau_id', 'name', 'guard_name']);
            $table->index(['name', 'guard_name']);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('display_name', 150);
            $table->string('module', 60)->index();
            $table->string('guard_name', 50)->default('web');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->foreignId('bureau_id')->nullable()->constrained('bureaus')->cascadeOnDelete();

            $table->index(['model_id', 'model_type'], 'model_has_roles_model_idx');
            $table->unique(['role_id', 'model_id', 'model_type'], 'model_has_roles_unique');
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->foreignId('bureau_id')->nullable()->constrained('bureaus')->cascadeOnDelete();

            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_idx');
            $table->unique(['permission_id', 'model_id', 'model_type'], 'model_has_permissions_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('otp_verifications');

        Schema::table('bureaus', function (Blueprint $table) {
            $table->dropForeign(['owner_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['bureau_id']);
            $table->dropColumn([
                'bureau_id', 'phone', 'designation', 'avatar_path', 'timezone',
                'is_active', 'is_super_admin', 'phone_verified_at',
                'last_login_at', 'last_login_ip', 'deleted_at',
            ]);
        });

        Schema::dropIfExists('bureau_settings');
        Schema::dropIfExists('bureaus');
    }
};
