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
        Schema::table('missions', function (Blueprint $table) {
            $table->boolean(column: 'is_phone')->default(false);
            $table->boolean(column: 'is_address')->default(false);
            $table->boolean(column: 'is_attractions')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropColumn('is_phone');
            $table->dropColumn('is_address');
            $table->dropColumn('is_attractions');
        });
    }
};
