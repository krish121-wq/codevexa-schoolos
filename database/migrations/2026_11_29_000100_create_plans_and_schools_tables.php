<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('price_monthly')->default(0);
            $table->unsignedInteger('max_students')->default(500);
            $table->unsignedInteger('max_staff')->default(50);
            $table->unsignedInteger('monthly_whatsapp_limit')->default(5000);
            $table->json('features_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->string('name', 180);
            $table->string('slug', 100)->unique();
            $table->string('custom_domain', 191)->nullable()->unique();
            $table->string('admission_prefix', 16)->default('SCH');
            $table->string('tagline', 255)->nullable();
            $table->string('email', 191)->nullable();
            $table->text('phone_encrypted')->nullable();
            $table->string('phone_hash', 64)->nullable()->index();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('pincode', 20)->nullable();
            $table->string('logo_path', 500)->nullable();
            $table->string('favicon_path', 500)->nullable();
            $table->string('primary_color', 7)->default('#0B7C8F');
            $table->string('accent_color', 7)->default('#F5A524');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->string('default_locale', 10)->default('en');
            $table->string('academic_year_label', 32)->default('2026-27');
            $table->json('working_days_json')->nullable();
            $table->string('attendance_cutoff_time', 8)->default('10:00');
            $table->unsignedInteger('attendance_edit_window_minutes')->default(120);
            $table->string('whatsapp_driver', 16)->default('log');
            $table->string('whatsapp_phone_number_id', 100)->nullable();
            $table->string('whatsapp_business_account_id', 100)->nullable();
            $table->text('whatsapp_access_token')->nullable();
            $table->text('whatsapp_app_secret')->nullable();
            $table->text('whatsapp_verify_token')->nullable();
            $table->string('razorpay_key_id', 120)->nullable();
            $table->text('razorpay_key_secret')->nullable();
            $table->text('razorpay_webhook_secret')->nullable();
            $table->json('fee_reminder_days_json')->nullable();
            $table->json('late_fee_rule_json')->nullable();
            $table->unsignedInteger('data_retention_days')->default(1095);
            $table->string('status', 20)->default('active')->index();
            $table->boolean('is_demo')->default(false);
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('school_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('module_key', 64);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'module_key']);
        });

        Schema::create('school_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('sequence_key', 32);
            $table->unsignedBigInteger('current_value')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'sequence_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_sequences');
        Schema::dropIfExists('school_modules');
        Schema::dropIfExists('schools');
        Schema::dropIfExists('plans');
    }
};
