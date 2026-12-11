<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', fn (Blueprint $table) => $table->foreignId('manager_id')->nullable()->constrained('employees')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('divisions', fn (Blueprint $table) => $table->dropConstrainedForeignId('manager_id'));
    }
};
