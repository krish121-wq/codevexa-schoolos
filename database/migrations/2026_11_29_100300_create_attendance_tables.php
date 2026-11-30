<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_registers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->date('date');
            $table->string('session', 20)->default('morning');
            $table->timestamp('marked_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('absence_alerts_sent')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'school_class_id', 'date', 'session'], 'attendance_reg_unique');
            $table->index(['school_id', 'date']);
        });

        Schema::create('attendance_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('register_id')->constrained('attendance_registers')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('present');
            $table->foreignId('marked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('marked_at')->nullable();
            $table->string('note', 300)->nullable();
            $table->timestamps();

            $table->unique(['register_id', 'student_id']);
            $table->index(['school_id', 'student_id']);
        });

        Schema::create('attendance_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('alert_date');
            $table->foreignId('whatsapp_message_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'alert_date']);
        });

        Schema::create('leave_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->string('review_note', 300)->nullable();
            $table->foreignId('decided_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'status']);
        });

        Schema::create('staff_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 20)->default('present');
            $table->time('in_time')->nullable();
            $table->time('out_time')->nullable();
            $table->string('note', 300)->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'user_id', 'date']);
            $table->index(['school_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendance');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('attendance_alerts');
        Schema::dropIfExists('attendance_entries');
        Schema::dropIfExists('attendance_registers');
    }
};
