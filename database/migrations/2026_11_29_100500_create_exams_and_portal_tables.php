<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_scales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->json('ranges_json');
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('school_id');
        });

        Schema::create('exam_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grading_scale_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('term_name', 50)->nullable();
            $table->string('type', 24)->default('sa1');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();

            $table->index(['school_id', 'academic_year_id']);
        });

        Schema::create('exam_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->decimal('max_marks', 6, 2)->default(100);
            $table->decimal('passing_marks', 6, 2)->default(33);
            $table->decimal('theory_max', 6, 2)->nullable();
            $table->decimal('practical_max', 6, 2)->nullable();
            $table->date('date')->nullable();
            $table->time('start_time')->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'subject_id', 'school_class_id'], 'exam_subj_unique');
        });

        Schema::create('mark_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('theory_marks', 6, 2)->nullable();
            $table->decimal('practical_marks', 6, 2)->nullable();
            $table->decimal('marks_obtained', 6, 2)->nullable();
            $table->string('grade', 8)->nullable();
            $table->decimal('grade_points', 4, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->boolean('is_absent')->default(false);
            $table->foreignId('entered_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_subject_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('result_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('published_by_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('published_at');
            $table->timestamps();

            $table->unique(['exam_id', 'school_class_id']);
        });

        Schema::create('exam_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exam_schedules')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->decimal('total_obtained', 8, 2)->default(0);
            $table->decimal('total_max', 8, 2)->default(0);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->string('overall_grade', 8)->nullable();
            $table->unsignedSmallInteger('class_rank')->nullable();
            $table->string('result_status', 20)->default('pass');
            $table->json('co_scholastic_json')->nullable();
            $table->text('teacher_remarks')->nullable();
            $table->string('report_card_file_id', 64)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['exam_id', 'student_id']);
            $table->index(['school_id', 'exam_id', 'school_class_id']);
        });

        Schema::create('portal_otp_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('phone_hash', 64);
            $table->string('otp_hash', 255);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'phone_hash']);
        });

        Schema::create('push_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->string('endpoint_hash', 64);
            $table->string('public_key', 300)->nullable();
            $table->string('auth_token', 300)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'endpoint_hash']);
            $table->index('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('portal_otp_sessions');
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('result_publications');
        Schema::dropIfExists('mark_entries');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exam_schedules');
        Schema::dropIfExists('grading_scales');
    }
};
