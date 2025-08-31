<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendance_missions', function (Blueprint $table) {
            $table->integer('complete_mission_count')->default(0);
            $table->integer('target_mission_count')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_missions', function (Blueprint $table) {
            $table->dropColumn('complete_mission_count');
            $table->dropColumn('target_mission_count');
        });
    }
};
