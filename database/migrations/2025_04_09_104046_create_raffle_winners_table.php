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
        Schema::create('raffle_winners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raffle_id')->constrained('raffles')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('raffle_entry_id')->constrained('raffle_entries')->onDelete('cascade');
            $table->string('prize_status')->default('pending')->comment('상품 상태(pending, delivered, expired)');
            $table->timestamp('awarded_at')->nullable()->comment('당첨 시간');
            $table->timestamp('claimed_at')->nullable()->comment('상품 수령 시간');
            $table->json('prize_data')->nullable()->comment('상품 관련 추가 데이터');
            $table->timestamps();
            $table->unique(['raffle_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raffle_winners');
    }
};
