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
        Schema::create('gem_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('gem_id')->constrained()->onDelete('cascade');
            $table->integer('attempt_level')->comment('시도한 레벨');
            $table->string('result')->comment('강화 결과');
            $table->boolean('used_enhancement_stone')->default(false)->comment('강화권 사용 여부');
            $table->boolean('used_protection_stone')->default(false)->comment('파괴방지권 사용 여부');
            $table->decimal('success_rate_used', 5, 2)->comment('사용된 성공률');
            $table->integer('points_earned')->default(0)->comment('획득 포인트');
            $table->integer('level_before')->comment('강화 전 레벨');
            $table->integer('level_after')->comment('강화 후 레벨');
            $table->timestamps();
            
            $table->index(['user_id', 'gem_id']);
            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gem_logs');
    }
};
