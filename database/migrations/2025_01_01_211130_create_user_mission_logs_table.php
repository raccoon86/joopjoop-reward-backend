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
        Schema::create('user_mission_logs', function (Blueprint $table) {
            $table->id(); // ID
            $table->foreignId('user_id')->constrained()->onDelete('set null')->index()->comment('유저 ID')->name('fk_user_mission_logs_users'); // 유저 ID 외래 키
            $table->foreignId('shop_id')->constrained()->onDelete('set null')->index()->comment('가맹점 ID')->name('fk_user_mission_logs_shops'); // 가맹점 ID 외래 키
            $table->foreignId('mission_id')->constrained()->onDelete('ser null')->index()->comment('미션 ID')->name('fk_user_mission_logs_missions'); // 미션 ID 외래 키
            $table->string('user_answer')->nullable()->comment('유저가 입력한 답변'); // 유저가 입력한 답변
            $table->enum('status', ['start', 'success', 'fail'])->default('start')->comment('미션 상태'); // 미션 상태
            $table->string('user_ip')->comment('유저 IP 주소'); // 유저 IP 주소
            $table->string('user_agent')->comment('유저 에이전트'); // 유저 에이전트
            $table->timestamps(); // 생성 및 수정 시간

            // 인덱스 추가
            $table->index(['user_id', 'mission_id', 'status']); // user_id, mission_id, status에 대한 복합 인덱스 추가
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_mission_logs');
    }
};
