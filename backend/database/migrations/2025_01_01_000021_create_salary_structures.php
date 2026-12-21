<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('salary_structures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
            $table->index(['school_id', 'is_active']);
        });

        Schema::create('salary_structure_components', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('salary_structure_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 16);          // allowance | deduction
            $table->string('amount_type', 16)->default('fixed'); // fixed | percentage
            $table->decimal('amount', 12, 2);
            $table->boolean('is_taxable')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index('salary_structure_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignUuid('salary_structure_id')
                ->nullable()
                ->after('department_id')
                ->constrained('salary_structures')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['salary_structure_id']);
            $table->dropColumn('salary_structure_id');
        });
        Schema::dropIfExists('salary_structure_components');
        Schema::dropIfExists('salary_structures');
    }
};
