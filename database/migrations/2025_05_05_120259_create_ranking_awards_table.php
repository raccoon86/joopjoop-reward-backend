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
        Schema::create('ranking_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('유저 ID');
            $table->string('period_type')->comment('랭킹 기간 타입 (monthly)');
            $table->string('period_key')->comment('랭킹 기간 키 (YYYY-MM)');
            $table->integer('ranking')->comment('순위');
            $table->integer('points_awarded')->comment('지급된 포인트');
            $table->integer('total_points')->comment('총 포인트');
            $table->timestamps();
            
            $table->index(['user_id', 'period_type', 'period_key']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ranking_awards');
    }
}; 