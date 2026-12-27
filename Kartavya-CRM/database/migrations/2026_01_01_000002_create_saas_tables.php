<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->string('billing_interval', 20)->default('monthly');
            $table->unsignedInteger('duration_days')->default(30);
            $table->decimal('price', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->unsignedInteger('max_clients')->default(100);
            $table->unsignedInteger('max_staff')->default(5);
            $table->unsignedInteger('storage_limit_mb')->default(1024);
            $table->unsignedInteger('monthly_sms_limit')->default(500);
            $table->unsignedInteger('monthly_whatsapp_limit')->default(500);
            $table->unsignedInteger('monthly_email_limit')->default(2000);
            $table->json('enabled_modules')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bureau_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('status', 30)->default('trialing')->index();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->index();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->boolean('auto_renew')->default(true);
            $table->decimal('price_snapshot', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->json('limits_snapshot')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'status']);
        });

        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('bureau_subscription_id')->nullable()->constrained('bureau_subscriptions')->nullOnDelete();
            $table->string('invoice_number', 60)->unique();
            $table->string('status', 30)->default('issued')->index();
            $table->string('currency', 10)->default('INR');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('line_items')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'status']);
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('bureau_subscription_id')->nullable()->constrained('bureau_subscriptions')->nullOnDelete();
            $table->foreignId('subscription_invoice_id')->nullable()->constrained('subscription_invoices')->nullOnDelete();
            $table->string('payment_reference', 80)->unique();
            $table->string('gateway', 40)->default('sandbox');
            $table->string('gateway_transaction_id', 120)->nullable()->index();
            $table->string('payment_method', 40)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('INR');
            $table->string('status', 30)->default('pending')->index();
            $table->boolean('is_sandbox')->default(true);
            $table->timestamp('paid_at')->nullable();
            $table->string('failure_reason')->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'status']);
        });

        Schema::create('demo_requests', function (Blueprint $table) {
            $table->id();
            $table->string('bureau_name', 150);
            $table->string('contact_name', 120);
            $table->string('email', 190)->index();
            $table->string('phone', 30);
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->unsignedInteger('estimated_clients')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 30)->default('new')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_requests');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('bureau_subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
};
