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
        Schema::create('user_activity_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_mission_available')->default(true);
            $table->timestamp('last_mission_available_at')->nullable();
            $table->boolean('is_quiz_available')->default(true);
            $table->timestamp('last_quiz_available_at')->nullable();
            $table->index(['is_mission_available', 'last_mission_available_at'])->name('mission_availability_index');
            $table->index(['is_quiz_available', 'last_quiz_available_at'])->name('quiz_availability_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_activity_status');
    }
};
