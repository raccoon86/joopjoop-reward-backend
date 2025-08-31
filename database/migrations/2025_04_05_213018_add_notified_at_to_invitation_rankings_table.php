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
        Schema::table('invitation_rankings', function (Blueprint $table) {
            $table->timestamp('notified_at')->nullable()->comment('알림 전송 시간');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invitation_rankings', function (Blueprint $table) {
            $table->dropColumn('notified_at');
        });
    }
};
