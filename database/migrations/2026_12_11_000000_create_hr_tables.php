<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('department');
            $table->string('position');
            $table->decimal('salary', 12, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->string('status');
            $table->time('arrival')->nullable();
            $table->time('departure')->nullable();
            $table->unique(['employee_id', 'day']);
            $table->timestamps();
        });
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);
            foreach (['base', 'bonus', 'deduction'] as $field) {
                $table->decimal($field, 12, 2);
            }
            $table->unique(['employee_id', 'period']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('employees');
    }
};
