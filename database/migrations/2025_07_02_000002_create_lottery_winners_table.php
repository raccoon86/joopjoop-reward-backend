<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lottery_winners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('play_id')->constrained('lottery_plays')->cascadeOnDelete();
            $table->unsignedInteger('amount')->comment('당첨 금액');
            $table->unsignedTinyInteger('rank')->comment('등수 1~5');
            $table->timestamps();

            $table->index(['rank', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lottery_winners');
    }
};
