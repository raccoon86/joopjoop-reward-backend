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
        Schema::create('shop_contracts', function (Blueprint $table) {
            $table->id(); // ID
            $table->foreignId('shop_id')->constrained()->onDelete('cascade')->index()->comment('가맹점 ID')->name('fk_shop_product_shops'); // 가맹점 ID
            $table->integer('visit_mission')->default(0)->comment('방문 미션');
            $table->integer('place_mission')->default(0)->comment('플레이스 미션');
            $table->integer('visit_mission_reward')->default(0)->comment('방문 미션 리워드');
            $table->integer('place_mission_reward')->default(0)->comment('플레이스 미션 리워드');
            $table->timestamp('contract_start_date')->comment('계약 시작일');
            $table->timestamp('contract_end_date')->comment('계약 종료일');
            $table->timestamp('visit_start_date')->nullable()->comment('검색 시작일');
            $table->timestamp('visit_end_date')->nullable()->comment('검색 종료일');
            $table->timestamp('place_start_date')->nullable()->comment('플레이스 시작일');
            $table->timestamp('place_end_date')->nullable()->comment('플레이스 종료일');
            $table->enum('status', ['init', 'start', 'end'])->default('init')->comment('계약 상태');
            $table->timestamps(); // 생성 및 수정 시간
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_contracts');
    }
};
