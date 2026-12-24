<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Questions belonging to an exam_subject. Replaces the "bulk score entry" model
        // for online exams — but can coexist (a subject may be online OR paper-based).
        Schema::create('exam_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->text('question_text');
            $table->string('question_type', 20);   // mcq | true_false | short_answer | essay
            $table->decimal('marks', 6, 2)->default(1);
            $table->unsignedSmallInteger('order')->default(0);
            $table->json('options')->nullable();    // for mcq: [{"id":"a","text":"..."},...]
            $table->text('correct_answer')->nullable(); // for auto-grading: option id / "true" / "false" / "short text"
            $table->text('explanation')->nullable();
            $table->timestamps();
            $table->index(['exam_subject_id', 'order']);
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->decimal('total_marks', 6, 2)->default(0);
            $table->decimal('obtained_marks', 6, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->string('status', 16)->default('in_progress'); // in_progress | submitted | graded
            $table->text('device_info')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'student_id', 'status']);
            $table->unique(['exam_subject_id', 'student_id', 'status'], 'attempt_unique_active');
        });

        Schema::create('exam_answers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('exam_question_id')->constrained()->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('marks_awarded', 6, 2)->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->unique(['exam_attempt_id', 'exam_question_id'], 'answer_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exam_questions');
    }
};
