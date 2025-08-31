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
        Schema::create('stamp_missions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('level')->comment('스탬프 미션 레벨 (1-7)');
            $table->integer('mission_count')->default(0)->comment('완료한 미션 수');
            $table->integer('target_mission_count')->default(1)->comment('출석체크 활성화를 위한 목표 미션 수');
            $table->boolean('is_completed')->default(false)->comment('해당 날짜 미션 완료 여부');
            $table->boolean('is_rewarded')->default(false)->comment('보상 지급 여부');
            $table->integer('reward_points')->nullable()->comment('지급된 포인트');
            $table->date('mission_date')->comment('미션 날짜');
            $table->timestamps();
            
            $table->unique(['user_id', 'level', 'mission_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stamp_missions');
    }
};
