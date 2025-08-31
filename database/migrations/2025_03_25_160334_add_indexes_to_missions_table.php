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
            $table->index(['user_id', 'user_ip']);
            $table->index(['completed_at', 'is_completed']);
            $table->index(['user_id', 'user_ip', 'completed_at', 'is_completed']);
            $table->index('is_phone');
            $table->index('is_attractions');
            $table->index('is_address');
            $table->index('keyword_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('missions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'user_ip']);
            $table->dropIndex(['completed_at', 'is_completed']);
            $table->dropIndex(['user_id', 'user_ip', 'completed_at', 'is_completed']);
            $table->dropIndex('is_phone');
            $table->dropIndex('is_attractions');
            $table->dropIndex('is_address');
            $table->dropIndex('keyword_id');
        });
    }
};
