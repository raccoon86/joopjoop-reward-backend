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
        Schema::create('attendance_missions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('date')->comment('출석 체크 날짜');
            $table->enum('status', ['waiting', 'started', 'success', 'acquired', 'failed'])->default('waiting');
            $table->integer('points')->default(0)->comment('획득 포인트');
            $table->integer('level')->default(1)->comment('출석 미션 레벨');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_missions');
    }
};
