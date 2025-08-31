<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->comment('유저 ID')->name('fk_currencies_users'); // 유저 ID
            $table->integer('points')->default(0)->comment('포인트'); // 포인트
            $table->integer('vouchers')->default(0)->comment('상품권'); // 상품권
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};