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
        Schema::table('stamp_missions', function (Blueprint $table) {
            $table->string('status')->default('waiting')->after('is_rewarded')->comment('미션 상태: waiting, in_progress, completed, failed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stamp_missions', function (Blueprint $table) {
            $table->dropColumn('status');
            //
        });
    }
};
