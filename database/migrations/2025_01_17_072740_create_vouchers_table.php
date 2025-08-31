<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId(column: 'voucher_type_id')->constrained()->onDelete('cascade')->index()->comment('상품권 타입')->name('fk_vouchers_voucher_types'); // 상품권 타입
            $table->string('name')->index()->comment('상품권 이름'); // 상품권 이름
            $table->text('description')->nullable()->comment('상품권 설명'); // 상품권 설명
            $table->text('exchange_description')->nullable()->comment('교환 설명'); // 교환 설명
            $table->text(column: 'warning_description')->nullable()->comment('주의사항'); // 주의사항
            $table->text(column: 'guide_description')->nullable()->comment('가이드 설명'); // 가이드 설명
            $table->string('image_url')->nullable()->comment('상품권 이미지 URL'); // 상품권 이미지 URL
            $table->integer('barcode')->comment('상품권의 바코드'); // 상품권의 바코드
            $table->integer('amount')->comment('상품권의 수량'); // 상품권의 수량
            $table->boolean('is_active')->default(true)->comment('활성화 여부'); // 활성화 여부
            $table->boolean('is_goal')->default(true)->comment('목표 상품권 여부'); // 목표 상품권 여부
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};