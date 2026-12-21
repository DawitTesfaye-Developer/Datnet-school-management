<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('term_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('type', 32)->default('midterm'); // midterm|final|quiz|assignment|project|continuous
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->decimal('weight', 5, 2)->default(100.00); // contribution to term grade (%)
            $table->string('status', 16)->default('draft'); // draft|active|published
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['academic_year_id', 'term_id']);
        });

        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('grade_level_id')->constrained()->cascadeOnDelete();
            $table->decimal('max_score', 6, 2)->default(100.00);
            $table->decimal('pass_mark', 6, 2)->default(50.00);
            $table->date('exam_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('room')->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'subject_id', 'grade_level_id'], 'exam_subject_grade_unique');
            $table->index('subject_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
    }
};