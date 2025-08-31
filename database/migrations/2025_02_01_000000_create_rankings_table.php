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
        Schema::create('rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('period_type', ['monthly', 'total'])->comment('월간, 누적 구분');
            $table->string('period_key')->comment('YYYY-MM 형식의 기간 키');
            $table->integer('mission_points')->default(0)->comment('미션 포인트');
            $table->integer('quiz_points')->default(0)->comment('퀴즈 포인트');
            $table->integer('invitation_points')->default(0)->comment('초대 포인트');
            $table->integer('total_points')->default(0)->comment('총 포인트');
            $table->integer('current_rank')->default(0)->comment('현재 랭킹');
            $table->integer('previous_rank')->default(0)->comment('이전 랭킹');
            $table->integer('rank_change')->default(0)->comment('랭킹 변동');
            $table->timestamp('notified_at')->nullable()->comment('알림 전송 시간');
            $table->timestamps();
            
            // 인덱스 추가
            $table->index(['period_type', 'period_key']);
            $table->index('current_rank');
            $table->index('total_points');
            $table->unique(['user_id', 'period_type', 'period_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rankings');
    }
}; 