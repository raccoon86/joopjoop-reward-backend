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
        Schema::create('contracts', function (Blueprint $table) {
            $table->id(); // 상품 ID
            $table->string('name')->comment('상품 명'); // 상품 명
            $table->integer('visit_mission')->default(1000)->comment('방문 미션 건');
            $table->integer('place_mission')->default(100)->comment('플레이스 미션 건');  
            $table->integer('visit_mission_reward')->default(5)->comment('검색 리워드 포인트'); 
            $table->integer('place_mission_reward')->default(15)->comment('플레이스 리워드 포인트');
            $table->timestamps(); // 생성 및 수정 시간
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
