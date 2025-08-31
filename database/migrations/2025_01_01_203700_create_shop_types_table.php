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
        Schema::create('shop_types', function (Blueprint $table) {
            $table->id(); // 타입 ID
            $table->string('name')->index()->comment('타입 명'); // 타입 명
            $table->timestamps(); // 생성 및 수정 시간
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_types');
    }
};
