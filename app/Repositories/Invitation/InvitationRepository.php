<?php

namespace App\Repositories\Invitation;

use App\Models\Invitation;
use Illuminate\Database\Eloquent\Collection;

class InvitationRepository
{
    public function createInvitation(int $userId, int $invitedUserId): Invitation
    {
        return Invitation::create([
            'user_id' => $userId,
            'invited_user_id' => $invitedUserId,
        ]);
    }

    public function getInvitedUserIdByUserId(int $userId): ?Invitation
    {
        return Invitation::where('invited_user_id', $userId)->first();
    }
}
