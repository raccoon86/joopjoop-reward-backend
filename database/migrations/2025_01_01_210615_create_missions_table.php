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
        Schema::create('missions', function (Blueprint $table) {
            $table->id(); // 미션 ID
            $table->foreignId('shop_id')->constrained()->onDelete('cascade')->index()->comment('가맹점 ID')->name('fk_missions_shops'); // 가맹점 ID
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->index()->comment('유저 ID')->name('fk_missions_users'); // 유저 ID
            $table->foreignId('mission_type_id')->constrained()->index()->comment('미션 타입')->name('fk_missions_mission_types'); // 미션 타입
            $table->string('correct_answer')->comment('정답'); // 미션 정답
            $table->boolean('answer_required')->default(true)->comment('정답 필요 여부'); // 정답 필요 여부
            $table->boolean('is_completed')->default(false)->comment('미션 완료 여부'); // 미션 완료 여부
            $table->timestamp('completed_at')->nullable()->comment('완료 시간'); // 완료 시간
            $table->string('user_ip')->nullable()->comment('유저 IP 주소'); // 유저 IP 주소
            $table->string('user_agent')->nullable()->comment('유저 에이전트'); // 유저 에이전트
            $table->timestamps(); // 생성 및 수정 시간

            // 인덱스 추가
            $table->index(['shop_id', 'user_id', 'mission_type_id']); // shop_id, user_id, mission_type_id에 대한 복합 인덱스 추가
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('missions');
    }
};

