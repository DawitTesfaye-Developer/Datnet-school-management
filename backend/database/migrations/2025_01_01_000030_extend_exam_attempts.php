<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Replace old unique with one that allows practice-mode repeats
        DB::statement('ALTER TABLE exam_attempts DROP CONSTRAINT IF EXISTS attempt_unique_active');

        // mode: 'exam' (single attempt) | 'practice' (many attempts)
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->string('mode', 16)->default('exam')->after('status');
            $table->unsignedInteger('violations_count')->default(0)->after('mode');
            $table->timestamp('last_violation_at')->nullable()->after('violations_count');
            $table->json('violations')->nullable()->after('last_violation_at');
        });

        // Only one in-progress exam attempt per student per subject
        DB::statement("
            CREATE UNIQUE INDEX attempt_unique_exam_active
            ON exam_attempts (exam_subject_id, student_id)
            WHERE mode = 'exam' AND status = 'in_progress'
        ");

        // Rich per-answer metadata
        Schema::table('exam_answers', function (Blueprint $table) {
            $table->boolean('is_flagged')->default(false)->after('answered_at');
            $table->unsignedInteger('time_spent_seconds')->nullable()->after('is_flagged');
            $table->string('confidence', 16)->nullable()->after('time_spent_seconds');
        });
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS attempt_unique_exam_active');
        Schema::table('exam_answers', function (Blueprint $table) {
            $table->dropColumn(['is_flagged', 'time_spent_seconds', 'confidence']);
        });
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn(['mode', 'violations_count', 'last_violation_at', 'violations']);
        });
    }
};
