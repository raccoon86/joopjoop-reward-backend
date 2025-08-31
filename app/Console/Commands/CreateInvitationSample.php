<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Invitation;
use App\Models\InvitationPoint;
use App\Models\Mission;
use App\Models\User;
use Illuminate\Console\Command;

class CreateInvitationSample extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-invitation-sample {user_id} {count=5}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '사용자에 대한 샘플 초대 데이터 생성';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $userId = $this->argument('user_id');
        $count = (int) $this->argument('count');
        
        $user = User::find($userId);
        
        if (!$user) {
            $this->error("사용자 ID {$userId}를 찾을 수 없습니다.");
            return;
        }
        
        $missions = Mission::inRandomOrder()->limit(5)->get();
        
        if ($missions->isEmpty()) {
            $this->error("미션 데이터가 없습니다.");
            return;
        }
        
        $this->info("사용자 {$user->name}을(를) 위한 초대 샘플 데이터 {$count}개를 생성합니다.");
        
        // 초대 받은 사용자 (랜덤하게 가져옴)
        $invitedUsers = User::where('id', '!=', $userId)
            ->inRandomOrder()
            ->limit($count)
            ->get();
            
        if ($invitedUsers->count() < $count) {
            $this->error("충분한 수의 다른 사용자가 없습니다. 샘플 데이터 생성을 중단합니다.");
            return;
        }
        
        $bar = $this->output->createProgressBar($count);
        $bar->start();
        
        foreach ($invitedUsers as $invitedUser) {
            // 초대 생성
            $invitation = Invitation::create([
                'user_id' => $userId,
                'invited_user_id' => $invitedUser->id,
            ]);
            
            // 임의의 미션에 대한 포인트 생성 (1~3개)
            $pointCount = rand(1, 3);
            $selectedMissions = $missions->random($pointCount);
            
            foreach ($selectedMissions as $mission) {
                $points = rand(10, 100) * 10; // 100 ~ 1000 포인트 랜덤 생성
                
                InvitationPoint::create([
                    'invitation_id' => $invitation->id,
                    'user_id' => $userId,
                    'invited_user_id' => $invitedUser->id,
                    'mission_id' => $mission->id,
                    'points' => $points,
                ]);
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine();
        $this->info("샘플 초대 데이터 생성 완료");
    }
} 