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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('실명');
            $table->string('nickname')->unique()->comment('닉��임');
            $table->string('email')->unique()->comment('이메일');
            $table->string('phone_number')->nullable()->comment('전화번호');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->comment('성별');
            $table->date('birth_date')->nullable()->comment('생년월일');
            $table->string('referral_code')->unique()->comment('추천코드');
            $table->string('user_role')->default('user')->comment('사용자 역할');
            
            // 로그인 관련
            $table->enum('provider', ['email', 'google', 'apple', 'kakao'])
                ->default('email')
                ->comment('로그인 타입');
            $table->string('social_id')->nullable()->comment('소셜 로그인 ID');

            // 소셜 로그인 추가 정보
            $table->string('profile_photo_url')->nullable()->comment('프로필 사진 URL');
            $table->string('social_nickname')->nullable()->comment('소셜 계정 닉네임');
            $table->string('social_email')->nullable()->comment('소셜 계정 이메일');
            $table->json('social_data')->nullable()->comment('기타 소셜 데이터');

            // 상태 관련
            $table->boolean('is_active')->default(true)->comment('활성화 상태');
            $table->boolean('is_marketing_agreed')->default(false)->comment('마케팅 수신 동의');
            $table->boolean('is_dormant')->default(false)->comment('휴면 계정 여부');
            $table->timestamp('last_login_at')->nullable()->comment('마지막 로그인 시간');

            // 기본 필드
            $table->timestamp('email_verified_at')->nullable()->comment('이메일 인증 시간');
            $table->string('password')->nullable()->comment('비밀번호');
            $table->rememberToken()->comment('자동 로그인 토큰');
            $table->timestamps();
            $table->softDeletes()->comment('계정 삭제 시간');

            // 인덱스 추가
            $table->index('phone_number');
            $table->index('birth_date');
            $table->index('provider');
            $table->index(['is_active', 'is_dormant']);
            $table->index('last_login_at');
            $table->index('created_at');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
