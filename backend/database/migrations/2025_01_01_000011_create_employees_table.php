<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_number');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 16)->nullable();
            $table->string('national_id')->nullable();
            $table->text('address')->nullable();
            $table->string('position');                     // Teacher, Accountant, Cleaner, …
            $table->foreignUuid('department_id')->nullable()->constrained()->nullOnDelete();
            $table->date('hire_date');
            $table->date('termination_date')->nullable();
            $table->string('status', 32)->default('active'); // active, on_leave, terminated
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'employee_number']);
            $table->index(['school_id', 'status']);
            $table->index('department_id');
        });

        Schema::create('employment_contracts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->string('contract_type'); // permanent, fixed_term, part_time, freelance
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->decimal('salary', 12, 2);
            $table->string('currency', 3)->default('ETB');
            $table->text('terms')->nullable();
            $table->string('status', 32)->default('active'); // active, terminated, expired
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        // Link teacher profiles to their HR record.
        Schema::table('teachers', function (Blueprint $table) {
            $table->foreignUuid('employee_id')
                ->nullable()
                ->after('user_id')
                ->constrained('employees')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropColumn('employee_id');
        });
        Schema::dropIfExists('employment_contracts');
        Schema::dropIfExists('employees');
    }
};