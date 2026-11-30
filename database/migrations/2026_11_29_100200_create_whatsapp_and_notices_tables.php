<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('meta_template_name', 100)->nullable();
            $table->string('language', 10)->default('en');
            $table->string('category', 32)->default('UTILITY');
            $table->text('body_en');
            $table->text('body_hi')->nullable();
            $table->json('placeholders_json')->nullable();
            $table->string('meta_template_id', 100)->nullable();
            $table->string('status', 24)->default('approved');
            $table->timestamps();

            $table->unique(['school_id', 'name']);
        });

        Schema::create('whatsapp_automation_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 64);
            $table->boolean('is_enabled')->default(true);
            $table->foreignId('template_id')->nullable()->constrained('whatsapp_templates')->nullOnDelete();
            $table->json('config_json')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'event_key']);
        });

        Schema::create('whatsapp_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('whatsapp_templates')->nullOnDelete();
            $table->string('rule_event_key', 64)->nullable();
            $table->string('driver', 16)->default('log');
            $table->string('direction', 16)->default('outbound');
            $table->string('recipient_phone_hash', 64)->nullable();
            $table->text('recipient_phone_encrypted')->nullable();
            $table->string('recipient_name', 150)->nullable();
            $table->string('context_type', 150)->nullable();
            $table->unsignedBigInteger('context_id')->nullable();
            $table->json('variables_json')->nullable();
            $table->text('rendered_body')->nullable();
            $table->string('status', 24)->default('queued');
            $table->string('meta_message_id', 191)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'context_type', 'context_id']);
            $table->index('meta_message_id');
        });

        Schema::create('whatsapp_usage_monthly', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('year_month', 7);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'year_month']);
        });

        Schema::create('whatsapp_opt_outs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('phone_hash', 64);
            $table->timestamp('opted_out_at');
            $table->timestamps();

            $table->unique(['school_id', 'phone_hash']);
        });

        Schema::create('notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->string('attachment_path', 191)->nullable();
            $table->string('audience', 32)->default('all');
            $table->json('target_ids_json')->nullable();
            $table->json('channels_json')->nullable();
            $table->boolean('is_emergency')->default(false);
            $table->string('status', 24)->default('sent');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'published_at']);
        });

        Schema::create('notice_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('whatsapp_message_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('guardians')->nullOnDelete();
            $table->string('recipient_label', 150)->nullable();
            $table->string('channel', 30);
            $table->string('status', 24)->default('queued');
            $table->text('error_message')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['notice_id', 'status']);
            $table->index(['school_id', 'recipient_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_deliveries');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('whatsapp_opt_outs');
        Schema::dropIfExists('whatsapp_usage_monthly');
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_automation_rules');
        Schema::dropIfExists('whatsapp_templates');
    }
};
