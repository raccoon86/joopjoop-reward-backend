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
        Schema::table('daily_mission_records', function (Blueprint $table) {
            $table->date(column: 'visit_start_date')->nullable();
            $table->date(column: 'visit_end_date')->nullable();
            $table->date(column: 'place_start_date')->nullable();
            $table->date(column: 'place_end_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_mission_records', function (Blueprint $table) {
            //
        });
    }
};
