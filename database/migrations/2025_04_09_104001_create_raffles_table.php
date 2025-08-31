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
        Schema::create('raffles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->onDelete('cascade');
            $table->integer('voucher_value')->comment('바우처 가치');
            $table->unsignedInteger('total_winners')->comment('총 당첨자 수');
            $table->unsignedInteger('entry_limit_per_user')->default(999999999)->comment('사용자 당 응모 제한 횟수');
            $table->timestamp('start_at')->comment('응모 시작 시간');
            $table->timestamp('end_at')->comment('응모 종료 시간');
            $table->boolean('is_active')->default(true)->comment('활성화 여부');
            $table->string('status')->default('pending')->comment('상태(pending, active, completed, canceled)');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raffles');
    }
};
