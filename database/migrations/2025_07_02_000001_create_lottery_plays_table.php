<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lottery_plays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('animal_first', 20)->comment('1번 구역 12지신');
            $table->string('animal_second', 20)->comment('2번 구역 12지신');
            $table->integer('reward_amount')->default(0)->comment('3번 구역 뽑힌 금액');
            $table->boolean('is_win')->default(false)->comment('당첨 여부');
            $table->integer('points_change')->default(0)->comment('증감 포인트(+당첨, -참가비, +꽝보상)');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('is_win');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lottery_plays');
    }
};
