<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('유저 ID')->name('fk_user_vouchers_users'); // 유저 ID    
            $table->foreignId('voucher_id')->constrained()->onDelete('set null')->comment('상품권 ID')->name('fk_user_vouchers_vouchers'); // 상품권 ID
            $table->integer('value')->default(0)->comment('상품권 가치'); // 상품권 가치
            $table->enum('status', ['purchased', 'used'])->comment('상태'); // 상태
            $table->timestamp('purchased_date')->nullable()->comment('구매 일자'); // 구매 일자
            $table->timestamp('used_date')->nullable()->comment('사용 일자'); // 사용 일자
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_vouchers');
    }
};