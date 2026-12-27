<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('code', 40);
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_days')->default(90);
            $table->decimal('price', 12, 2);
            $table->string('currency', 10)->default('INR');
            $table->unsignedInteger('max_proposals')->nullable();
            $table->unsignedInteger('max_contact_views')->nullable();
            $table->unsignedInteger('max_meetings')->nullable();
            $table->json('benefits')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['bureau_id', 'code']);
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->constrained('membership_plans')->restrictOnDelete();
            $table->date('start_date');
            $table->date('expiry_date')->index();
            $table->string('status', 30)->default('active')->index();
            $table->decimal('price_paid', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->unsignedInteger('proposals_used')->default(0);
            $table->unsignedInteger('contact_views_used')->default(0);
            $table->boolean('auto_renew')->default(false);
            $table->timestamp('expiry_reminded_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bureau_id', 'client_id', 'status']);
            $table->index(['bureau_id', 'expiry_date', 'status']);
        });

        Schema::create('membership_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('memberships')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('from_plan_id')->nullable()->constrained('membership_plans')->nullOnDelete();
            $table->foreignId('to_plan_id')->nullable()->constrained('membership_plans')->nullOnDelete();
            $table->string('action', 30);
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->date('previous_expiry_date')->nullable();
            $table->date('new_expiry_date')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['bureau_id', 'membership_id']);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('code', 40);
            $table->string('type', 30)->default('offline');
            $table->string('gateway', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('config')->nullable();
            $table->timestamps();

            $table->unique(['bureau_id', 'code']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained('memberships')->nullOnDelete();
            $table->string('invoice_number', 60);
            $table->string('status', 30)->default('issued')->index();
            $table->string('currency', 10)->default('INR');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('amount_refunded', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2)->default(0);
            $table->date('issue_date');
            $table->date('due_date')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->json('line_items')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['bureau_id', 'invoice_number']);
            $table->index(['bureau_id', 'status', 'issue_date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained('memberships')->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('payment_reference', 80)->unique();
            $table->string('receipt_number', 80)->nullable();
            $table->string('payment_type', 20)->default('payment');
            $table->foreignId('refund_of_payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('gateway', 40)->default('offline');
            $table->string('gateway_transaction_id', 150)->nullable()->index();
            $table->string('method_label', 50)->default('cash');
            $table->decimal('amount', 12, 2);
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->string('status', 30)->default('pending')->index();
            $table->boolean('is_sandbox')->default(true);
            $table->timestamp('paid_at')->nullable();
            $table->string('failure_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['bureau_id', 'status', 'paid_at']);
            $table->index(['bureau_id', 'client_id']);
        });

        Schema::create('payment_gateway_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bureau_id')->nullable()->constrained('bureaus')->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('gateway', 40)->index();
            $table->string('event', 80)->index();
            $table->string('gateway_transaction_id', 150)->nullable()->index();
            $table->string('status', 30)->nullable();
            $table->boolean('signature_verified')->default(false);
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('membership_transactions');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
    }
};
