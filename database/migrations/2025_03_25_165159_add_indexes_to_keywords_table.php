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
            // 키워드 조회 성능 향상을 위한 인덱스
            $table->index(['shop_id', 'is_active', 'is_visit_mission']);
            $table->index('name');
            $table->index(['is_phone', 'is_address', 'is_attraction']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('keywords', function (Blueprint $table) {
            // 인덱스 삭제
            $table->dropIndex(['shop_id', 'is_active', 'is_visit_mission']);
            $table->dropIndex(['name']);
            $table->dropIndex(['is_phone', 'is_address', 'is_attraction']);
        });
    }
};
