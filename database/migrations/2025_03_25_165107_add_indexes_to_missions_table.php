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
            // 미션 시작 API에서 가장 자주 사용되는 쿼리를 위한 인덱스
            $table->index(['user_id', 'created_at']);
            $table->index(['user_ip', 'created_at']);
            $table->index(['user_id', 'is_completed']);
            $table->index(['shop_id', 'is_completed']);
            $table->index(['user_ip', 'completed_at']);
            $table->index(['mission_type_id', 'is_completed']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('missions', function (Blueprint $table) {
            // 인덱스 삭제
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['user_ip', 'created_at']);
            $table->dropIndex(['user_id', 'is_completed']);
            $table->dropIndex(['shop_id', 'is_completed']);
            $table->dropIndex(['user_ip', 'completed_at']);
            $table->dropIndex(['mission_type_id', 'is_completed']);
        });
    }
};
