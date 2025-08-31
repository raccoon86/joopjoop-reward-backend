<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Models\Invitation;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_referral_used')->default(false)->after('referral_code');
        });

        // 기존 사용자들의 초대 코드 사용 여부 업데이트
        $this->updateExistingUsers();
    }

    /**
     * 기존 사용자들의 초대 코드 사용 여부 업데이트
     */
    private function updateExistingUsers(): void
    {
        // 초대 받은 사용자들 (invited_user_id가 존재하는 사용자들)
        $invitedUserIds = Invitation::whereNotNull('invited_user_id')->pluck('invited_user_id');
        
        // 초대 받은 사용자들의 is_referral_used 값을 true로 업데이트
        if ($invitedUserIds->isNotEmpty()) {
            User::whereIn('id', $invitedUserIds)->update(['is_referral_used' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_referral_used');
        });
    }
};
