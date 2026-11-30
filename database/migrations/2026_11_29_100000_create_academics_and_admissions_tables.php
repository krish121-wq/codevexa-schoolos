<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('label', 32);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'label']);
            $table->index(['school_id', 'is_current']);
        });

        Schema::create('school_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->string('section', 16)->default('A');
            $table->foreignId('class_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('room_no', 20)->nullable();
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'academic_year_id', 'name', 'section'], 'classes_unique_per_year');
            $table->index(['school_id', 'academic_year_id']);
        });

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 100);
            $table->string('code', 20)->nullable();
            $table->string('type', 24)->default('core');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'school_class_id']);
        });

        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('admission_no', 32);
            $table->unsignedSmallInteger('roll_no')->nullable();
            $table->string('full_name', 150);
            $table->date('dob')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('blood_group', 8)->nullable();
            $table->string('photo_path', 191)->nullable();
            $table->string('house', 50)->nullable();
            $table->string('previous_school', 200)->nullable();
            $table->text('address_encrypted')->nullable();
            $table->text('health_notes_encrypted')->nullable();
            $table->string('status', 24)->default('active');
            $table->timestamp('dpdp_consent_at')->nullable();
            $table->timestamp('dpdp_erasure_requested_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'admission_no']);
            $table->index(['school_id', 'academic_year_id', 'school_class_id'], 'students_year_class_idx');
            $table->index(['school_id', 'status']);
        });

        Schema::create('guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('relation', 32)->default('father');
            $table->text('phone_encrypted')->nullable();
            $table->string('phone_hash', 64)->nullable();
            $table->text('email_encrypted')->nullable();
            $table->string('profession', 100)->nullable();
            $table->text('address_encrypted')->nullable();
            $table->boolean('is_primary_contact')->default(false);
            $table->boolean('whatsapp_opt_in')->default(true);
            $table->timestamp('whatsapp_opt_in_at')->nullable();
            $table->timestamp('whatsapp_opted_out_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
            $table->index(['school_id', 'phone_hash']);
            $table->index(['school_id', 'user_id']);
        });

        Schema::create('guardian_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 50);
            $table->string('policy_version', 24)->default('1.0');
            $table->boolean('granted')->default(true);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });

        Schema::create('sibling_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id_a')->constrained('students')->cascadeOnDelete();
            $table->foreignId('student_id_b')->constrained('students')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_id_a', 'student_id_b']);
        });

        Schema::create('enquiries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('applicant_name', 150);
            $table->string('class_applied_for', 50);
            $table->text('phone_encrypted')->nullable();
            $table->string('phone_hash', 64)->nullable();
            $table->text('email_encrypted')->nullable();
            $table->string('source', 50)->nullable();
            $table->string('stage', 24)->default('new');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('follow_up_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'stage']);
            $table->index(['school_id', 'phone_hash']);
        });

        Schema::create('admissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->string('application_no', 32);
            $table->string('applicant_name', 150);
            $table->date('dob')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('class_applied_for', 50);
            $table->string('previous_school', 200)->nullable();
            $table->string('previous_class', 50)->nullable();
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_relation', 32)->default('father');
            $table->text('guardian_phone_encrypted')->nullable();
            $table->string('guardian_phone_hash', 64)->nullable();
            $table->text('guardian_email_encrypted')->nullable();
            $table->text('address_encrypted')->nullable();
            $table->json('documents_json')->nullable();
            $table->string('stage', 32)->default('new');
            $table->text('review_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('follow_up_at')->nullable();
            $table->timestamp('decision_at')->nullable();
            $table->foreignId('decision_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('converted_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'application_no']);
            $table->index(['school_id', 'stage']);
            $table->index(['school_id', 'guardian_phone_hash']);
        });

        Schema::create('admission_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained()->cascadeOnDelete();
            $table->string('from_stage', 32)->nullable();
            $table->string('to_stage', 32);
            $table->text('remarks')->nullable();
            $table->foreignId('changed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'admission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_status_logs');
        Schema::dropIfExists('admissions');
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('sibling_links');
        Schema::dropIfExists('guardian_consents');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('academic_years');
    }
};
