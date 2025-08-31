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
        Schema::create('daily_mission_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->onDelete('set null')->index()->comment('가맹점 ID')->name('fk_daily_mission_records_shops'); // 가맹점 ID
            $table->integer('visit_mission_count')->default(0)->comment('방문 미션 카운트');
            $table->integer('place_mission_count')->default(0)->comment('플레이스 미션 카운트');
            $table->date('date')->comment('날짜');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_mission_records');
    }
};
