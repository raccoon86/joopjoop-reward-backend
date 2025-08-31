<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\User;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_phone_verified')->default(false)->after('phone_number');
        });

        // 기존 사용자들의 핸드폰 인증 상태 업데이트
        $this->updateExistingUsers();
    }

    /**
     * 기존 사용자들의 핸드폰 인증 상태 업데이트
     */
    private function updateExistingUsers(): void
    {
        // 핸드폰 번호가 있는 사용자들은 인증된 것으로 간주
        User::whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->update(['is_phone_verified' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_phone_verified');
        });
    }
};
