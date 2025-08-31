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
        Schema::table('user_mission_logs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('mission_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('shop_id')->nullable()->constrained()->onDelete('cascade');
            $table->integer('keyword_id')->nullable();
            $table->string('keyword')->nullable();

            $table->index(['user_id', 'mission_id', 'shop_id', 'keyword_id']);
            $table->index('user_id');
            $table->index('mission_id');
            $table->index('shop_id');
            $table->index('keyword_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_mission_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->dropForeign(['mission_id']);
            $table->dropColumn('mission_id');
            $table->dropForeign(['shop_id']);
            $table->dropColumn('shop_id');
            $table->dropColumn('keyword_id');
            $table->dropColumn('keyword');

            $table->dropIndex(['user_id', 'mission_id', 'shop_id', 'keyword_id']);
            $table->dropIndex('user_id');
            $table->dropIndex('mission_id');
            $table->dropIndex('shop_id');
            $table->dropIndex('keyword_id');
        });
    }
};