<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->json('hr_settings')->nullable());
        Schema::table('divisions', fn (Blueprint $t) => $t->boolean('finance_access')->default(false));
        DB::table('divisions')->where('name', 'Finance')->update(['finance_access' => true]);
        Schema::table('employees', function (Blueprint $t) {
            $t->date('contract_review')->nullable();
            $t->string('employee_code', 64)->nullable();
            $t->unique(['user_id', 'employee_code']);
        });
        Schema::table('payslips', fn (Blueprint $t) => $t->decimal('overtime_pay', 12, 2)->default(0));
    }

    public function down(): void
    {
        Schema::table('payslips', fn (Blueprint $t) => $t->dropColumn('overtime_pay'));
        Schema::table('employees', function (Blueprint $t) {
            $t->dropUnique(['user_id', 'employee_code']);
            $t->dropColumn(['employee_code', 'contract_review']);
        });
        Schema::table('divisions', fn (Blueprint $t) => $t->dropColumn('finance_access'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('hr_settings'));
    }
};
