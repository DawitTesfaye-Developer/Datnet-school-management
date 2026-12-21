<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('report_cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('term_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained()->nullOnDelete();

            $table->decimal('total_weighted_score', 6, 2)->default(0);
            $table->decimal('average_score', 6, 2)->default(0);
            $table->string('overall_grade', 10)->nullable();
            $table->decimal('gpa_points', 4, 2)->nullable();
            $table->unsignedInteger('rank_in_class')->nullable();
            $table->unsignedInteger('class_size')->nullable();
            $table->decimal('attendance_percentage', 5, 2)->nullable();

            $table->string('status', 16)->default('draft'); // draft | published
            $table->timestamp('published_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('remarks', 500)->nullable();

            $table->timestamps();

            $table->unique(
                ['student_id', 'academic_year_id', 'term_id'],
                'report_card_student_year_term_unique'
            );
            $table->index(['school_id', 'status']);
            $table->index(['section_id', 'term_id']);
        });

        Schema::create('report_card_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('report_card_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('weighted_score', 6, 2)->default(0);
            $table->decimal('max_possible', 6, 2)->default(100);
            $table->string('letter_grade', 10)->nullable();
            $table->decimal('gpa_points', 4, 2)->nullable();
            $table->string('remarks', 255)->nullable();

            $table->timestamps();
            $table->unique(['report_card_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_card_entries');
        Schema::dropIfExists('report_cards');
    }
};
