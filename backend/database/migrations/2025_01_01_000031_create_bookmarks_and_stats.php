<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_bookmarks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'exam_subject_id'], 'bookmark_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_bookmarks');
    }
};
