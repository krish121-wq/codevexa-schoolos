<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 32)->nullable();
            $table->string('type', 24)->default('tuition');
            $table->string('frequency', 24)->default('monthly');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('school_id');
        });

        Schema::create('fee_structures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->unsignedTinyInteger('due_day')->default(10);
            $table->date('due_date')->nullable();
            $table->unsignedTinyInteger('late_fee_grace_days')->default(0);
            $table->decimal('late_fee_per_day', 8, 2)->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'academic_year_id', 'school_class_id', 'fee_head_id'], 'fee_struct_unique');
        });

        Schema::create('fee_discounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('category', 32)->default('scholarship');
            $table->string('type', 16)->default('percent');
            $table->decimal('value', 8, 2);
            $table->json('applicable_heads_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('school_id');
        });

        Schema::create('student_fee_discounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('discount_id')->constrained('fee_discounts')->cascadeOnDelete();
            $table->foreignId('applied_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'discount_id']);
        });

        Schema::create('fee_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_no', 32);
            $table->string('billing_period', 50)->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('late_fee_amount', 10, 2)->default(0);
            $table->decimal('net_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->date('issue_date')->nullable();
            $table->date('due_date');
            $table->string('status', 24)->default('due');
            $table->string('payment_link_token', 64)->nullable()->unique();
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'invoice_no']);
            $table->index(['school_id', 'student_id', 'status']);
            $table->index(['school_id', 'due_date', 'status']);
        });

        Schema::create('fee_line_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained()->cascadeOnDelete();
            $table->string('description', 150)->nullable();
            $table->decimal('amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('fee_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_mode', 24)->default('cash');
            $table->string('razorpay_order_id', 100)->nullable();
            $table->string('razorpay_payment_id', 100)->nullable()->unique();
            $table->string('razorpay_signature', 300)->nullable();
            $table->string('cheque_no', 50)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('reference_no', 100)->nullable();
            $table->string('status', 24)->default('captured');
            $table->string('receipt_no', 32)->nullable();
            $table->string('receipt_path', 191)->nullable();
            $table->foreignId('collected_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'invoice_id']);
            $table->index(['school_id', 'paid_at']);
        });

        Schema::create('fee_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained('fee_payments')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('reason', 255);
            $table->string('gateway_refund_id', 100)->nullable();
            $table->foreignId('refunded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at');
            $table->timestamps();

            $table->index('school_id');
        });

        Schema::create('fee_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('fee_invoices')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('fee_payments')->nullOnDelete();
            $table->string('entry_type', 16);
            $table->decimal('amount', 10, 2);
            $table->decimal('balance_after', 10, 2)->default(0);
            $table->string('narration', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'student_id']);
        });

        Schema::create('fee_reminders_log', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
            $table->smallInteger('reminder_offset_days')->default(0);
            $table->string('channel', 30)->default('whatsapp');
            $table->timestamp('sent_at');
            $table->string('message_id', 100)->nullable();
            $table->timestamps();

            $table->unique(['invoice_id', 'reminder_offset_days', 'channel'], 'fee_reminder_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_reminders_log');
        Schema::dropIfExists('fee_ledger_entries');
        Schema::dropIfExists('fee_refunds');
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_line_items');
        Schema::dropIfExists('fee_invoices');
        Schema::dropIfExists('student_fee_discounts');
        Schema::dropIfExists('fee_discounts');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_heads');
    }
};
