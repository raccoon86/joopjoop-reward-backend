<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id(); // 가맹점 ID
            $table->string('name')->index()->comment('가맹점 명'); // 가맹점 명
            $table->foreignId('shop_type_id')->constrained()->onDelete('cascade')->index()->comment('가맹점 타입')->name('fk_shops_shop_types'); // 가맹점 타입
            $table->string('address')->comment('주소'); // 주소
            $table->integer('phone_number')->comment('전화번호'); // 전화번호
            $table->integer('place_id')->comment('플레이스 ID'); // 플레이스 ID
            $table->string('place_url')->comment('플레이스 URL'); // 플레이스 URL
            $table->string('keywords')->comment('검색 키워드'); // 검색 키워드
            $table->string('attraction')->comment(comment: '명소'); // 명소
            $table->boolean('is_active')->default(true)->comment('활성화 여부'); // 활성화 여부
            $table->timestamps(); // 생성 및 수정 시간
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shops');
    }
};
