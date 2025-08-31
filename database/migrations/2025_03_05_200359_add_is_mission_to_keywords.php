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
        Schema::table('keywords', function (Blueprint $table) {
            $table->boolean('is_phone')->default(false);
            $table->boolean('is_address')->default(false);
            $table->boolean('is_attraction')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('keywords', function (Blueprint $table) {
            $table->dropColumn('is_phone');
            $table->dropColumn('is_address');
            $table->dropColumn('is_attraction');
        });
    }
};
