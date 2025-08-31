<?php

namespace App\Repositories\AppReview;

use App\Models\AppReview;
use App\Models\User;

class AppReviewRepository
{
    public function createAppReview(User $user, string $platform): void
    {
        $appReview = new AppReview();
        $appReview->user_id = $user->id;
        $appReview->platform = $platform;
        $appReview->is_reviewed = true;
        $appReview->save();
    }
}
