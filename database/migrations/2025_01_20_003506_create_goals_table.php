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
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('유저 ID')->name('fk_goals_users'); // 유저 ID    
            $table->foreignId('voucher_id')->constrained()->onDelete('cascade')->comment('상품권 ID')->name('fk_goals_vouchers'); // 상품권 ID
            $table->timestamp('start_date')->nullable()->comment('시작 일자'); // 시작 일자
            $table->timestamp('completed_date')->nullable()->comment('완료 일자'); // 완료 일자
            $table->boolean('is_completed')->default(false)->comment('완료 여부'); // 완료 여부
            $table->integer('value')->default(0)->comment('목표 가치'); // 목표 가치
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
