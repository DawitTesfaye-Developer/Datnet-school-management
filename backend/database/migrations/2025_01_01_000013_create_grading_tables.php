<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
            $table->index(['school_id', 'is_active']);
        });

        Schema::create('grading_scale_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grading_scale_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 10);
            $table->decimal('min_score', 6, 2);
            $table->decimal('gpa_points', 4, 2)->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
            $table->index(['grading_scale_id', 'min_score']);
            $table->unique(['grading_scale_id', 'grade']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_scale_items');
        Schema::dropIfExists('grading_scales');
    }
};