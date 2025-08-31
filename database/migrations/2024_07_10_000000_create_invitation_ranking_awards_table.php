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
        Schema::create('invitation_ranking_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('유저 ID');
            $table->string('period_type')->default('weekly')->comment('랭킹 기간 타입 (weekly, monthly)');
            $table->string('period_key')->comment('주차 또는 월 키 (YYYY-WW 또는 YYYY-MM)');
            $table->integer('ranking')->comment('랭킹 순위');
            $table->integer('points_awarded')->comment('지급된 포인트');
            $table->dateTime('notified_at')->nullable()->comment('알림 발송 시간');
            $table->integer('week_number')->comment('주차 번호');
            $table->timestamps();
            
            // 유저별 동일 기간 중복 수상 방지
            $table->unique(['user_id', 'period_key', 'period_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitation_ranking_awards');
    }
}; 