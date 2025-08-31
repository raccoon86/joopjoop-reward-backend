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
        Schema::create('invitation_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('유저 ID');
            $table->string('period_type')->comment('랭킹 기간 타입 (weekly, monthly)');
            $table->string('period_key')->comment('랭킹 기간 키 (YYYY-WW, YYYY-MM)');
            $table->integer('total_points')->default(0)->comment('기간 내 총 포인트');
            $table->integer('current_rank')->default(0)->comment('현재 랭킹');
            $table->integer('previous_rank')->default(0)->comment('이전 랭킹');
            $table->integer('rank_change')->default(0)->comment('랭킹 변동');
            $table->timestamps();
            
            $table->unique(['user_id', 'period_type', 'period_key']);
            $table->index(['period_type', 'period_key', 'total_points']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitation_rankings');
    }
};
