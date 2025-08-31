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
        Schema::create('stamp_mission_winners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('stamp_mission_id')->constrained()->onDelete('cascade');
            $table->integer('level')->comment('당첨된 스탬프 미션 레벨 (5 또는 7)');
            $table->integer('reward_points')->comment('당첨된 포인트 (550 또는 7770)');
            $table->date('won_at')->comment('당첨 날짜');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stamp_mission_winners');
    }
};
