<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->text('otp_secret')->nullable();
            $t->bigInteger('otp_step')->default(0);
        });
        Schema::table('employees', function (Blueprint $t) {
            $t->foreignId('account_id')->nullable()->unique()->constrained('users');
            $t->foreignId('manager_id')->nullable()->constrained('employees');
            $t->text('contact')->nullable();
            $t->string('contract')->nullable();
            $t->date('expires')->nullable();
            $t->date('joined')->nullable();
            $t->date('exited')->nullable();
            $t->string('shift_start')->default('09:00');
            $t->string('shift_end')->default('17:00');
            $t->unsignedSmallInteger('allowance')->default(12);
        });
        Schema::table('attendances', function (Blueprint $t) {
            $t->text('location')->nullable();
            $t->unsignedInteger('overtime')->default(0);
        });
        DB::table('attendances')->whereNotNull('departure')->chunkById(250, function ($rows) {
            foreach ($rows as $row) {
                $minutes = max(0, (int) ((strtotime($row->departure) - strtotime('17:00')) / 60));
                if ($minutes) {
                    DB::table('attendances')->where('id', $row->id)->update(['overtime' => $minutes]);
                }
            }
        });
        Schema::table('payslips', fn (Blueprint $t) => $t->decimal('tax', 12, 2)->default(0));
        Schema::create('staff_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('kind');
            $t->text('reason');
            $t->date('starts')->nullable();
            $t->date('ends')->nullable();
            $t->unsignedInteger('days')->default(0);
            $t->decimal('amount', 12, 2)->nullable();
            $t->string('status')->default('Pending');
            $t->foreignId('reviewer_id')->nullable()->constrained('users');
            $t->timestamps();
        });
        Schema::create('bulletins', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('employee_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('kind');
            $t->text('body');
            $t->foreignId('survey_id')->nullable()->constrained('bulletins')->cascadeOnDelete();
            $t->unique(['survey_id', 'employee_id']);
            $t->unsignedTinyInteger('rating')->nullable();
            $t->boolean('done')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulletins');
        Schema::dropIfExists('staff_requests');
        Schema::table('payslips', fn (Blueprint $t) => $t->dropColumn('tax'));
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn(['location', 'overtime']));
        Schema::table('employees', function (Blueprint $t) {
            $t->dropUnique(['account_id']);
            $t->dropConstrainedForeignId('account_id');
            $t->dropConstrainedForeignId('manager_id');
            $t->dropColumn(['contact', 'contract', 'expires', 'joined', 'exited', 'shift_start', 'shift_end', 'allowance']);
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['otp_secret', 'otp_step']));
    }
};
