<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lottery_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('animal_first');
            $table->unsignedTinyInteger('animal_second');
            $table->unsignedInteger('reward_amount')->default(0);
            $table->boolean('is_win')->default(false);
            $table->boolean('is_committed')->default(false);
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lottery_sessions');
    }
};
