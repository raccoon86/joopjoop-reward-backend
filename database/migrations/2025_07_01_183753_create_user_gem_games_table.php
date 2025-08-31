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
        Schema::create('user_gem_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('daily_attempts_used')->default(0)->comment('오늘 사용한 시도 횟수');
            $table->date('last_attempt_date')->nullable()->comment('마지막 시도 날짜');
            $table->boolean('enhancement_stone_enabled')->default(false)->comment('강화권 사용 여부 토글');
            $table->boolean('protection_stone_enabled')->default(false)->comment('파괴방지권 사용 여부 토글');
            $table->integer('total_points_earned')->default(0)->comment('총 획득 포인트');
            $table->timestamps();
            
            $table->unique(['user_id']);
            $table->index(['user_id']);
            $table->index('last_attempt_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_gem_games');
    }
};
