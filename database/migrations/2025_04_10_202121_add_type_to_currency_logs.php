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
        Schema::table('currency_logs', function (Blueprint $table) {
            $table->integer('type')->default(0)->nullable();
            $table->integer('tickets')->default(0)->nullable();
            $table->integer('total_tickets')->default(0)->nullable();
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('currency_logs', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
