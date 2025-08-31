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
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id(); // 기본 키
            $table->foreignId('quiz_category_id')->constrained('quiz_categories')->onDelete('cascade');
            $table->string('level'); // 퀴즈 난이도
            $table->text('question'); // 질문
            $table->text('description'); // 설명
            $table->boolean('correct_answer'); // 정답 (OX)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
