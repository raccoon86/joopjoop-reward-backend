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
            // 미션 생성 시 자주 조회하는 필드에 인덱스 추가
            $table->index(['shop_id', 'date']);
            $table->index(['date', 'visit_end_date']);
            $table->index('visit_mission_count');
            $table->index('place_mission_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_mission_records', function (Blueprint $table) {
            // 인덱스 삭제
            $table->dropIndex(['shop_id', 'date']);
            $table->dropIndex(['date', 'visit_end_date']);
            $table->dropIndex(['visit_mission_count']);
            $table->dropIndex(['place_mission_count']);
        });
    }
};
