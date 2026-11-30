<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 100);
            $table->string('title', 200);
            $table->json('content_json')->nullable();
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'slug']);
        });

        Schema::create('cms_banners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('subtitle', 500)->nullable();
            $table->string('image_path', 191)->nullable();
            $table->string('cta_text', 100)->nullable();
            $table->string('cta_url', 500)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
        });

        Schema::create('cms_gallery_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('caption', 300)->nullable();
            $table->string('image_path', 191);
            $table->string('album', 100)->default('Campus');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'album']);
        });

        Schema::create('cms_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('image_path', 191)->nullable();
            $table->date('event_date');
            $table->time('event_time')->nullable();
            $table->string('venue', 200)->nullable();
            $table->string('type', 24)->default('event');
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'event_date']);
        });

        Schema::create('cms_staff_highlights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('designation', 150);
            $table->string('qualification', 150)->nullable();
            $table->string('photo_path', 191)->nullable();
            $table->text('bio')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('school_id');
        });

        Schema::create('cms_toppers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('student_name', 150);
            $table->string('class_name', 50);
            $table->string('academic_year', 32);
            $table->decimal('percentage', 5, 2);
            $table->string('rank_label', 50)->nullable();
            $table->string('photo_path', 191)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('school_id');
        });

        Schema::create('cms_testimonials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('author_name', 150);
            $table->string('author_role', 100)->nullable();
            $table->string('photo_path', 191)->nullable();
            $table->text('content');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('school_id');
        });

        Schema::create('contact_enquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('email_encrypted')->nullable();
            $table->text('phone_encrypted')->nullable();
            $table->string('phone_hash', 64)->nullable();
            $table->string('subject', 200)->nullable();
            $table->text('message');
            $table->string('ip_address', 45)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['school_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_enquiries');
        Schema::dropIfExists('cms_testimonials');
        Schema::dropIfExists('cms_toppers');
        Schema::dropIfExists('cms_staff_highlights');
        Schema::dropIfExists('cms_events');
        Schema::dropIfExists('cms_gallery_items');
        Schema::dropIfExists('cms_banners');
        Schema::dropIfExists('cms_pages');
    }
};
