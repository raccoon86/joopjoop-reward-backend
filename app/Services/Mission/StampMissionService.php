<?php

declare(strict_types=1);

namespace App\Services\Mission;

use App\Http\Responses\ApiResponse;
use App\Models\StampMission;
use App\Models\StampMissionWinner;
use App\Models\User;
use App\Repositories\Currency\CurrencyRepository;
use App\Repositories\Mission\MissionRepository;
use App\Repositories\Mission\StampMissionRepository;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StampMissionService
{
    // 보상 포인트
    const LEVEL_REWARDS = [
        1 => 10,   // 1단계: 10포인트
        2 => 10,   // 2단계: 10포인트
        3 => 30,   // 3단계: 30포인트
        4 => 10,   // 4단계: 10포인트
        5 => 50,   // 5단계: 기본 50포인트 (당첨시 550포인트)
        6 => 10,   // 6단계: 10포인트
        7 => 70,   // 7단계: 기본 70포인트 (당첨시 7770포인트)
    ];

    // 5단계 당첨 확률 (100명 중 1명)
    const LEVEL_5_WINNING_PROBABILITY = 0.01;

    // 7단계 당첨 확률 (1000명 중 1명)
    const LEVEL_7_WINNING_PROBABILITY = 0.001;

    // 당첨시 보상 포인트
    const LEVEL_5_WINNING_REWARD = 550;
    const LEVEL_7_WINNING_REWARD = 7770;

    protected StampMissionRepository $stampMissionRepository;
    protected CurrencyRepository $currencyRepository;

    protected MissionRepository $missionRepository;

    public function __construct(
        StampMissionRepository $stampMissionRepository,
        CurrencyRepository $currencyRepository,
        MissionRepository $missionRepository
    ) {
        $this->stampMissionRepository = $stampMissionRepository;
        $this->currencyRepository = $currencyRepository;
        $this->missionRepository = $missionRepository;
    }

    /**
     * 스탬프 미션 초기화 (7단계 스탬프 미션 생성)
     */
    public function initializeStampMissions(User $user): void
    {
        // 이미 스탬프 미션이 있는지 확인
        $lastMission = $this->stampMissionRepository->getLastStampMission($user->id);

        // 이미 스탬프 미션이 있고, 7일이 지나지 않았다면 초기화하지 않음
        if ($lastMission && $lastMission->mission_date->diffInDays(Carbon::today()) < 7) {
            return;
        }

        // 트랜잭션 시작
        DB::beginTransaction();

        try {
            // 7단계 스탬프 미션 생성
            $this->stampMissionRepository->createStampMissionsForUser($user->id);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('스탬프 미션 초기화 실패: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 미션 완료 시 스탬프 미션 카운트 증가
     */
    public function incrementMissionCount(User $user): JsonResponse
    {
        $todayMission = $this->stampMissionRepository->getTodayStampMission($user->id);

        // 이미 미션이 완료된 경우 추가 카운트 증가 없이 현재 상태 반환
        if ($todayMission && ($todayMission->is_completed || $todayMission->status === StampMission::STATUS_COMPLETED)) {
            return ApiResponse::success([
                'stamp_mission' => $todayMission,
                'is_button_active' => $todayMission->isCheckButtonActive(),
                'already_completed' => true,
            ]);
        }
        $currentLevel = $todayMission->level ?? 1;
        // 오늘의 미션 카운트 증가
        $stampMission = $this->stampMissionRepository->incrementMissionCount($user->id, $currentLevel);

        return ApiResponse::success([
            'stamp_mission' => $stampMission,
            'is_button_active' => $stampMission->isCheckButtonActive(),
            'already_completed' => false
        ]);
    }

    /**
     * 스탬프 미션 출석체크 처리
     */
    public function checkAttendance(User $user, int $level): JsonResponse
    {
        // 해당 레벨의 스탬프 미션 조회
        $stampMission = $this->stampMissionRepository->getStampMissionByLevel($user->id, $level);

        if (!$stampMission) {
            return ApiResponse::error(null, '스탬프 미션을 찾을 수 없습니다.');
        }

        // 이미 완료된 미션이면 오류 반환
        if ($stampMission->is_completed) {
            return ApiResponse::error(null, '이미 완료된 스탬프 미션입니다.');
        }

        // 출석체크 버튼이 활성화되지 않았으면 오류 반환
        if (!$stampMission->isCheckButtonActive()) {
            return ApiResponse::error(null, '미션을 10개 이상 완료해야 출석체크가 가능합니다.');
        }

        // 트랜잭션 시작
        DB::beginTransaction();

        try {
            // 포인트 계산
            $rewardPoints = self::LEVEL_REWARDS[$level];
            $isWinner = false;
            $specialReward = 0;

            // 5단계 또는 7단계에 대한 추가 당첨 확률 계산
            if ($level === 5 && $this->isWinner(self::LEVEL_5_WINNING_PROBABILITY)) {
                $isWinner = true;
                $specialReward = self::LEVEL_5_WINNING_REWARD;
                $rewardPoints = $specialReward;
            } elseif ($level === 7 && $this->isWinner(self::LEVEL_7_WINNING_PROBABILITY)) {
                $isWinner = true;
                $specialReward = self::LEVEL_7_WINNING_REWARD;
                $rewardPoints = $specialReward;
            }

            // 스탬프 미션 완료 처리
            $this->stampMissionRepository->completeStampMission($stampMission->id, $rewardPoints);

            // 당첨자로 등록
            if ($isWinner) {
                $this->stampMissionRepository->registerWinner(
                    $user->id,
                    $stampMission->id,
                    $level,
                    $rewardPoints
                );
            }

            // 사용자에게 포인트 지급
            $this->currencyRepository->updateUserPoints(
                $user,
                $rewardPoints,
                "{$level}단계 스탬프 미션 보상"
            );

            DB::commit();

            // 응답 데이터 준비
            $responseData = [
                'stamp_mission' => $stampMission->fresh(),
                'reward_points' => $rewardPoints,
                'is_winner' => $isWinner,
                'special_reward' => $specialReward,
            ];

            // 7단계 완료인 경우 새 사이클 시작 메시지 추가
            if ($level === 7) {
                $responseData['cycle_completed'] = true;
                $responseData['message'] = '모든 단계를 완료하셨습니다. 새로운 사이클이 시작됩니다.';
            }

            return ApiResponse::success($responseData);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('스탬프 미션 출석체크 실패: ' . $e->getMessage());
            return ApiResponse::error('스탬프 미션 출석체크 처리 중 오류가 발생했습니다.');
        }
    }

    /**
     * 특정 확률로 당첨 여부 결정
     */
    private function isWinner(float $probability): bool
    {
        return mt_rand(1, 100000) / 100000 <= $probability;
    }

    /**
     * 스탬프 미션 현황 조회
     */
    public function getStampMissionStatus(User $user): JsonResponse
    {
        // 현재 진행 중인 스탬프 미션 확인
        $lastMission = $this->stampMissionRepository->getLastStampMission($user->id);
        $todayMissionCount = $this->missionRepository->getCompletedTodayMissionCount($user->id);

        // 스탬프 미션이 없으면 초기화
        if (!$lastMission) {
            $this->initializeStampMissions($user);
        }

        if($todayMissionCount >= 10) {
            $this->stampMissionRepository->incrementMissionCount($user->id, $lastMission->level);
        }

        // 사용자의 스탬프 미션 레벨별 데이터 수집
        $stampMissions = [];
        for ($level = 1; $level <= 7; $level++) {
            $mission = $this->stampMissionRepository->getStampMissionByLevel($user->id, $level);
            if ($mission) {
                $stampMissions[] = [
                    'id' => $mission->id,
                    'level' => $mission->level,
                    'mission_count' => $mission->mission_count,
                    'target_mission_count' => $mission->target_mission_count,
                    'is_completed' => $mission->is_completed,
                    'is_rewarded' => $mission->is_rewarded,
                    'reward_points' => $mission->reward_points ?? 0,
                    'mission_date' => $mission->mission_date->format('Y-m-d'),
                    'is_button_active' => $mission->isCheckButtonActive(),
                ];
            }
        }

        return ApiResponse::success([
            'stamp_missions' => $stampMissions,
            'current_level' => $this->stampMissionRepository->getCurrentLevel($user->id),
        ]);
    }

    /**
     * 스탬프 미션 당첨자 목록 조회
     */
    public function getWinnersList(): JsonResponse
    {
        // 5단계와 7단계 당첨자 조회
        $level5Winners = $this->stampMissionRepository->getWinnersByLevel(5);
        $level7Winners = $this->stampMissionRepository->getWinnersByLevel(7);

        // 당첨자 정보 가공
        $level5WinnersList = $level5Winners->map(function ($winner) {
            return [
                'id' => $winner->id,
                'level' => $winner->level,
                'user_id' => $winner->user_id,
                'nickname' => $winner->user->nickname,
                'reward_points' => $winner->reward_points,
                'won_at' => $winner->won_at->format('Y-m-d'),
            ];
        });

        $level7WinnersList = $level7Winners->map(function ($winner) {
            return [
                'id' => $winner->id,
                'level' => $winner->level,
                'user_id' => $winner->user_id,
                'nickname' => $winner->user->nickname,
                'reward_points' => $winner->reward_points,
                'won_at' => $winner->won_at->format('Y-m-d'),
            ];
        });

        return ApiResponse::success([
            'level5_winners' => $level5WinnersList,
            'level7_winners' => $level7WinnersList,
        ]);
    }

    /**
     * 스탬프 미션 실패 및 리셋 처리
     *
     * 실패 시 1단계부터 다시 시작
     */
    public function failAndResetMission(User $user): JsonResponse
    {
        try {
            $this->stampMissionRepository->failAndReset($user->id);

            return ApiResponse::success([
                'message' => '스탬프 미션이 리셋되었습니다. 다시 1단계부터 시작해주세요.',
            ]);
        } catch (\Exception $e) {
            Log::error('스탬프 미션 리셋 실패: ' . $e->getMessage());
            return ApiResponse::error('스탬프 미션 리셋 중 오류가 발생했습니다.');
        }
    }

    /**
     * 일일 스탬프 미션 체크 (자정에 실행될 스케줄러 작업)
     *
     * 전날 완료되지 않은 미션이 있는 사용자는 1단계로 리셋
     */
    public function dailyMissionCheck(): void
    {
        try {
            DB::beginTransaction();

            // 어제 미완료 미션 찾기
            $incompleteMissions = $this->stampMissionRepository->findIncompleteYesterdayMissions();

            $processedCount = 0;
            $errorCount = 0;

            foreach ($incompleteMissions as $mission) {
                try {
                    $this->stampMissionRepository->failAndReset($mission->user_id);
                    Log::info('스탬프 미션 미완료로 리셋 처리됨', [
                        'user_id' => $mission->user_id,
                        'mission_date' => $mission->mission_date,
                        'level' => $mission->level,
                    ]);

                    $processedCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    Log::error('스탬프 미션 리셋 실패', [
                        'user_id' => $mission->user_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            DB::commit();

            Log::info('스탬프 미션 일일 체크 완료', [
                'processed_count' => $processedCount,
                'error_count' => $errorCount,
                'total_incomplete_missions' => count($incompleteMissions),
            ]);

            // 완료된 레벨 7 미션 자동 리셋 실행
            $this->processCompletedLevel7Missions();
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('스탬프 미션 일일 체크 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * 미션 상태 업데이트: 어제 미션은 실패처리
     */
    private function updateMissionStatuses(): void
    {
        $yesterday = Carbon::yesterday();
        $today = Carbon::today();

        // 어제 미션 중 완료되지 않은 것은 실패로 표시
        StampMission::where('mission_date', $yesterday)
            ->where('is_completed', false)
            ->update(['status' => StampMission::STATUS_FAILED]);
    }

    /**
     * 현재 미션 상태 확인
     */
    public function checkMissionStatus(User $user): JsonResponse
    {
        // 현재 진행 중인 레벨 계산
        $currentLevel = $this->stampMissionRepository->getCurrentLevel($user->id);

        // 현재 레벨의 미션 조회
        $mission = $this->stampMissionRepository->getStampMissionByLevel($user->id, $currentLevel);

        // 미션이 없으면 초기화
        if (!$mission) {
            $this->initializeStampMissions($user);
            $mission = $this->stampMissionRepository->getStampMissionByLevel($user->id, $currentLevel);
        }

        return ApiResponse::success([
            'mission_id' => $mission->id,
            'level' => $mission->level,
            'mission_count' => $mission->mission_count,
            'target_mission_count' => $mission->target_mission_count,
            'status' => $mission->status,
            'is_completed' => $mission->is_completed,
            'is_failed' => $mission->status === StampMission::STATUS_FAILED,
            'mission_date' => $mission->mission_date->format('Y-m-d'),
        ]);
    }

    /**
     * 새로운 스탬프 미션 사이클 시작
     *
     * 모든 단계를 완료한 사용자만 새 사이클을 시작할 수 있음
     */
    public function startNewCycle(User $user): JsonResponse
    {
        // 완료된 레벨 수 확인
        $completedLevelsCount = $this->stampMissionRepository->getCompletedLevelsCount($user->id);

        // 레벨 7까지 모두 완료되었는지 확인
        $allLevelsCompleted = $completedLevelsCount === 7;

        // 레벨 7 미션의 완료 여부 직접 확인
        $level7Mission = $this->stampMissionRepository->getStampMissionByLevel($user->id, 7);
        $level7Completed = $level7Mission && $level7Mission->status === StampMission::STATUS_COMPLETED;

        // 모든 단계가 완료되지 않았다면 오류 반환
        if (!$allLevelsCompleted || !$level7Completed) {
            return ApiResponse::error('모든 단계를 완료해야 새 사이클을 시작할 수 있습니다.');
        }

        try {
            // 새로운 사이클 시작
            $this->stampMissionRepository->startNewCycle($user->id);

            // 최신 상태 조회
            $currentLevel = $this->stampMissionRepository->getCurrentLevel($user->id);

            return ApiResponse::success([
                'message' => '새로운 스탬프 미션 사이클이 시작되었습니다.',
                'current_level' => $currentLevel,
                'all_missions_reset' => true
            ]);
        } catch (\Exception $e) {
            Log::error('새 스탬프 미션 사이클 시작 실패: ' . $e->getMessage());
            return ApiResponse::error('새 사이클 시작 중 오류가 발생했습니다.');
        }
    }

    /**
     * 모든 단계를 완료한 사용자의 미션 사이클 자동 리셋 (스케줄러용)
     *
     * 모든 단계(레벨 7까지)를 완료한 사용자들의 미션을 찾아 새 사이클을 시작합니다.
     */
    public function autoResetCompletedCycles(): array
    {
        $stats = [
            'processed' => 0,
            'success' => 0,
            'failed' => 0,
        ];

        try {
            // 레벨 7이 완료된 미션 찾기
            $completedLevel7Missions = $this->stampMissionRepository->findCompletedLevel7Missions();

            if ($completedLevel7Missions->isEmpty()) {
                Log::info('완료된 레벨 7 미션이 없습니다. 자동 리셋 건너뜁니다.');
                return $stats;
            }

            Log::info('완료된 레벨 7 미션 처리 시작', [
                'total_missions' => $completedLevel7Missions->count()
            ]);

            foreach ($completedLevel7Missions as $mission) {
                $stats['processed']++;

                try {
                    // 사용자의 완료된 레벨 수 확인 (모든 7단계가 완료되었는지)
                    $completedLevelsCount = $this->stampMissionRepository->getCompletedLevelsCount($mission->user_id);

                    // 모든 7단계가 완료되었을 때만 새 사이클 시작
                    if ($completedLevelsCount === 7) {
                        $this->stampMissionRepository->startNewCycle($mission->user_id);
                        $stats['success']++;

                        Log::info('사용자의 스탬프 미션 새 사이클이 자동으로 시작되었습니다.', [
                            'user_id' => $mission->user_id
                        ]);
                    }
                } catch (\Exception $e) {
                    $stats['failed']++;

                    Log::error('사용자의 스탬프 미션 새 사이클 시작 실패', [
                        'user_id' => $mission->user_id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return $stats;
        } catch (\Exception $e) {
            Log::error('스탬프 미션 자동 리셋 중 오류 발생', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * 완료된 레벨 7 미션 처리
     *
     * 모든 단계를 완료한 사용자의 미션 사이클을 자동으로 리셋합니다.
     */
    private function processCompletedLevel7Missions(): void
    {
        try {
            // 완료된 레벨 7 미션 자동 리셋 실행
            $stats = $this->autoResetCompletedCycles();

            Log::info('완료된 레벨 7 미션 자동 리셋 결과', $stats);
        } catch (\Exception $e) {
            Log::error('완료된 레벨 7 미션 자동 리셋 중 오류 발생', [
                'error' => $e->getMessage(),
            ]);
            // 이 부분의 오류는 주요 미션 체크에 영향을 주지 않도록 예외를 던지지 않음
        }
    }

    /**
     * 5단계와 7단계 당첨 확률 테스트
     *
     * 웹에서 당첨 확률을 시뮬레이션하여 몇 번째 시도에 당첨되는지 확인
     *
     * @param int $level 테스트할 레벨 (5 또는 7)
     * @param int $maxAttempts 최대 시도 횟수
     * @param float|null $customProbability 사용자 지정 확률 (null일 경우 기본 확률 사용)
     * @return JsonResponse
     */
    public function testWinningProbability(int $level, int $maxAttempts = 10000, ?float $customProbability = null): JsonResponse
    {
        // 시도 횟수 제한 (100,000 이상은 서버 부하가 큼)
        $maxAttempts = min($maxAttempts, 100000);

        // 레벨에 따른 확률 설정 (사용자 지정 확률이 있으면 해당 값 사용)
        $probability = $customProbability ?? ($level === 5 ? self::LEVEL_5_WINNING_PROBABILITY : self::LEVEL_7_WINNING_PROBABILITY);

        // 확률 설명 텍스트 생성
        if ($customProbability !== null) {
            $probabilityText = "{$customProbability} (사용자 지정 확률)";
        } else {
            $probabilityText = $level === 5
                ? "0.01 (100명 중 1명)"
                : "0.0001 (10000명 중 1명)";
        }

        $simulationResults = [];
        $won = false;
        $winningAttempt = 0;

        // 당첨 시뮬레이션
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $randomValue = mt_rand(1, 100000) / 100000;
            $isWinner = $randomValue <= $probability;

            // 결과 배열이 너무 크지 않도록 100개 간격으로만 저장하거나 당첨된 경우만 저장
            if ($isWinner || $attempt % 100 == 0 || $attempt <= 10 || ($won && $attempt <= $winningAttempt + 10)) {
                $simulationResults[] = [
                    'attempt' => $attempt,
                    'won' => $isWinner,
                    'random_value' => $randomValue
                ];
            }

            if ($isWinner) {
                $won = true;
                $winningAttempt = $attempt;
                break;
            }
        }

        return ApiResponse::success([
            'level' => $level,
            'probability' => $probabilityText,
            'won' => $won,
            'attempts' => $won ? $winningAttempt : $maxAttempts,
            'simulation_results' => $simulationResults,
            'used_probability' => $probability,
            'total_attempts' => $attempt - 1
        ]);
    }

    /**
     * 실제 사용자들을 대상으로 무작위 당첨 테스트 실행
     *
     * @param int $userCount 테스트할 사용자 수
     * @param int $level 테스트할 레벨 (5 또는 7)
     * @return JsonResponse
     */
    public function testWithRealUsers(int $userCount = 100, int $level = 5): JsonResponse
    {
        try {
            // 레벨에 따른 확률 설정
            $probability = $level === 5 ? 0.01 : 0.001; // 5단계: 1%, 7단계: 0.1%

            // 사용자를 무작위로 선택
            $users = User::where('is_active', true)
                ->inRandomOrder()
                ->limit($userCount)
                ->get(['id', 'nickname']);

            if ($users->isEmpty()) {
                return ApiResponse::error('테스트할 사용자가 없습니다.');
            }

            $testResults = [];
            $winners = [];
            $winnerCount = 0;

            // 트랜잭션 시작
            DB::beginTransaction();

            try {
                // 각 사용자에 대해 당첨 여부 테스트
                foreach ($users as $user) {
                    $randomValue = mt_rand(1, 100000) / 100000; // 0~1 사이의 랜덤 값
                    $won = $randomValue <= $probability;

                    $testResult = [
                        'user_id' => $user->id,
                        'nickname' => $user->nickname,
                        'random_value' => $randomValue,
                        'won' => $won
                    ];

                    $testResults[] = $testResult;

                    if ($won) {
                        $winnerCount++;

                        // 당첨된 경우, 당첨자 정보 저장
                        $rewardPoints = $level === 5 ? self::LEVEL_5_WINNING_REWARD : self::LEVEL_7_WINNING_REWARD;

                        // 스탬프 미션 생성 또는 조회
                        $stampMission = StampMission::firstOrCreate(
                            [
                                'user_id' => $user->id,
                                'level' => $level,
                                'mission_date' => Carbon::today(),
                            ],
                            [
                                'mission_count' => 1,
                                'target_mission_count' => 1,
                                'is_completed' => true,
                                'is_rewarded' => true,
                                'status' => StampMission::STATUS_COMPLETED,
                                'reward_points' => $rewardPoints,
                            ]
                        );

                        // 당첨자 테이블에 저장
                        $winner = StampMissionWinner::create([
                            'user_id' => $user->id,
                            'stamp_mission_id' => $stampMission->id,
                            'level' => $level,
                            'reward_points' => $rewardPoints,
                            'won_at' => Carbon::today(),
                        ]);

                        // 결과에 추가
                        $winners[] = [
                            'id' => $winner->id,
                            'user_id' => $user->id,
                            'nickname' => $user->nickname,
                            'reward_points' => $rewardPoints,
                            'won_at' => $winner->won_at->format('Y-m-d')
                        ];
                    }
                }

                DB::commit();

                // 결과 반환
                return ApiResponse::success([
                    'level' => $level,
                    'tested_users_count' => count($users),
                    'winner_count' => $winnerCount,
                    'target_probability' => $probability,
                    'actual_win_rate' => $winnerCount / count($users),
                    'test_results' => $testResults,
                    'winners' => $winners
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('당첨자 저장 중 오류 발생: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error('실제 사용자 테스트 중 오류 발생: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return ApiResponse::error('테스트 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }
}
