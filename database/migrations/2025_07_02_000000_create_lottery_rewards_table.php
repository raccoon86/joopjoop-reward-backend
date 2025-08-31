<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lottery_rewards', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('amount')->comment('당첨 포인트');
            $table->unsignedInteger('weight')->default(1)->comment('가중치');
            $table->timestamps();

            $table->index('weight');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lottery_rewards');
    }
};
