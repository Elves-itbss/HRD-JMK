<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unique(['user_id', 'name']);
        });
        Schema::table('employees', fn (Blueprint $table) => $table->foreignId('division_id')->nullable()->constrained()->restrictOnDelete());
        foreach (DB::table('employees')->select('user_id', 'department')->distinct()->get() as $row) {
            $id = DB::table('divisions')->insertGetId(['user_id' => $row->user_id, 'name' => $row->department]);
            DB::table('employees')->where('user_id', $row->user_id)->where('department', $row->department)->update(['division_id' => $id]);
        }
        Schema::table('employees', fn (Blueprint $table) => $table->dropColumn('department'));
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $table) => $table->string('department')->default(''));
        foreach (DB::table('divisions')->get() as $division) {
            DB::table('employees')->where('division_id', $division->id)->update(['department' => $division->name]);
        }
        Schema::table('employees', fn (Blueprint $table) => $table->dropConstrainedForeignId('division_id'));
        Schema::dropIfExists('divisions');
    }
};
