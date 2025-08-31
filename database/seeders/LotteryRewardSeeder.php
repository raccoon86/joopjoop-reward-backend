<?php

namespace Database\Seeders;

use App\Models\LotteryReward;
use Illuminate\Database\Seeder;

class LotteryRewardSeeder extends Seeder
{
    public function run(): void
    {
        $rewards = [
            ['amount' => 10, 'weight' => 60],
            ['amount' => 20, 'weight' => 30],
            ['amount' => 50, 'weight' => 9],
            ['amount' => 100, 'weight' => 1],
        ];

        foreach ($rewards as $r) {
            LotteryReward::updateOrCreate(['amount' => $r['amount']], ['weight' => $r['weight']]);
        }
    }
}
