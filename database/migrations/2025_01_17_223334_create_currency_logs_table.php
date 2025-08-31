<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currency_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('set null')->comment('유저 ID')->name('fk_currency_logs_users'); // 유저 ID
            $table->string('status')->comment('적립 , 사용, 교환'); // 적립 , 사용, 교환
            $table->integer('points')->comment('포인트'); // 포인트
            $table->integer('total_points')->comment('총 포인트'); // 총 포인트
            $table->string('description')->nullable()->comment('예시: 10포인트 적립, 10포인트 사용, 네이버 포인트 100원 교환'); // 예시: '10포인트 적립', '10포인트 사용', '네이버 포인트 100원 교환'
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currency_logs');
    }
}; 