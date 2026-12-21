<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('section_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('term_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('teacher_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('taken_by')->constrained('users');
            $table->date('date');
            $table->string('session_type', 16)->default('daily'); // daily | period
            $table->unsignedTinyInteger('period')->nullable();
            $table->string('status', 16)->default('draft');      // draft | submitted | approved
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'date']);
            $table->index(['section_id', 'date']);
            $table->index('status');
        });

        // Prevent duplicate daily sessions and duplicate period sessions (nullable-safe).
        DB::statement("
            CREATE UNIQUE INDEX attendance_sessions_daily_unique
            ON attendance_sessions (section_id, date)
            WHERE session_type = 'daily'
        ");
        DB::statement("
            CREATE UNIQUE INDEX attendance_sessions_period_unique
            ON attendance_sessions (section_id, date, period, subject_id)
            WHERE session_type = 'period'
        ");

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16); // present | absent | late | excused
            $table->string('remarks', 255)->nullable();
            $table->timestamps();

            $table->unique(
                ['attendance_session_id', 'student_id'],
                'attendance_records_session_student_unique'
            );
            $table->index('student_id');
        });

        Schema::create('attendance_correction_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('attendance_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('old_status', 16);
            $table->string('new_status', 16);
            $table->string('reason', 500);
            $table->string('status', 16)->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 500)->nullable();
            $table->timestamps();

            $table->index(['attendance_record_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_correction_requests');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sessions');
    }
};