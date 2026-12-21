<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('discipline_incidents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->string('incident_type', 16)->default('minor');
            $table->string('category')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('status', 16)->default('reported');
            $table->unsignedSmallInteger('severity_points')->default(0);
            $table->timestamps();
            $table->index(['school_id', 'status']);
            $table->index(['student_id', 'status']);
        });

        Schema::create('discipline_actions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('incident_id')->constrained('discipline_incidents')->cascadeOnDelete();
            $table->string('action_type');
            $table->text('description')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('incident_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discipline_actions');
        Schema::dropIfExists('discipline_incidents');
    }
};
