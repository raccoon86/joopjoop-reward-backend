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
        Schema::create('gem_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('item_type', ['enhancement_stone', 'protection_stone'])->comment('아이템 타입 (강화권/파괴방지권)');
            $table->integer('quantity')->default(0)->comment('현재 보유 수량');
            $table->integer('total_obtained')->default(0)->comment('총 획득 수량');
            $table->integer('total_used')->default(0)->comment('총 사용 수량');
            $table->timestamp('last_obtained_at')->nullable()->comment('마지막 획득 시간');
            $table->timestamp('last_used_at')->nullable()->comment('마지막 사용 시간');
            $table->timestamps();
            
            $table->unique(['user_id', 'item_type']);
            $table->index(['user_id', 'item_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gem_inventories');
    }
};
