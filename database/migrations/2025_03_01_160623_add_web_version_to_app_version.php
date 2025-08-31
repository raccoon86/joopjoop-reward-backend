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
        Schema::table('app_version', function (Blueprint $table) {
            $table->string('app_version')->nullable();
            $table->string('web_version')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('app_version', function (Blueprint $table) {
            $table->dropColumn('app_version');
            $table->dropColumn('web_version');
        });
    }
};
