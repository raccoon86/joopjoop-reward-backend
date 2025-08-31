<?php

declare(strict_types=1);

namespace App\Services\Quiz;

use App\Models\Currency;
use App\Models\CurrencyLog;
use App\Models\Quiz;
use App\Models\QuizCategory;
use App\Models\UserQuiz;
use App\Repositories\Mission\MissionRepository;
use App\Repositories\User\UserActivityStatusRepository;
use App\Services\Currency\CurrencyLogService;
use App\Services\Currency\CurrencyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use function App\Services\info;
use function App\Services\now;

class QuizService
{
    private CurrencyService $currencyService;
    private CurrencyLogService $currencyLogService;
    private MissionRepository $missionRepository;
    private UserActivityStatusRepository $userActivityStatusRepository;

    public function __construct(
        CurrencyService $currencyService,
        CurrencyLogService $currencyLogService,
        MissionRepository $missionRepository,
        UserActivityStatusRepository $userActivityStatusRepository
    ) {
        $this->currencyService = $currencyService;
        $this->currencyLogService = $currencyLogService;
        $this->missionRepository = $missionRepository;
        $this->userActivityStatusRepository = $userActivityStatusRepository;
    }

    /**
     * 모든 퀴즈를 조회합니다.
     *
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getAllQuizzes(int $perPage, int $page): LengthAwarePaginator
    {
        return Quiz::paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * 모든 퀴즈 카테고리를 조회합니다.
     *
     * @return Collection
     */
    public function getAllCategories(): Collection
    {
        return QuizCategory::orderBy('name')->get();
    }

    public function getQuizById(int $id): Quiz
    {
        return Quiz::findOrFail($id);
    }

    public function availableQuiz(\Illuminate\Contracts\Auth\Authenticatable $user, Request $request): array
    {
        $userId = $user->id;

        $latestQuiz = $this->userActivityStatusRepository->findByUserId($userId);
        if(!$latestQuiz) {
            $this->userActivityStatusRepository->updateQuizAvailability($userId, true);
            $latestQuiz = $this->userActivityStatusRepository->findByUserId($userId);
        }
        $isQuizAvailable = $latestQuiz->is_quiz_available;
        // 마지막 미션 완료 시간 확인 (1시간 이내인지 체크하기 위함)
        $latestQuizTime = $latestQuiz ? Carbon::parse($latestQuiz->last_quiz_available_at) : null;
        $now = Carbon::now();
        $remainingTime = $latestQuizTime ? $latestQuizTime->diffInMinutes($now) : 0;
        $remainingTime = 5 - floor($remainingTime);
        $isWithinFiveMinutes = $remainingTime <= 0;

        \Log::info('미션 시간 계산', [
            'remaining_time' => $remainingTime,
            'is_within_five_minutes' => $isWithinFiveMinutes
        ]);

        if($isQuizAvailable === false) {
            info('퀴즈 가능 여부1', ['is_available' => $isQuizAvailable]);
            $result['is_available'] = false;
            $result['remaining_time'] = $remainingTime < 0 ? 0 : $remainingTime;
        } else {
            info('퀴즈 가능 여부2', ['is_available' => $isQuizAvailable]);
            $this->userActivityStatusRepository->updateQuizAvailability($userId, true);
            $result['is_available'] = true;
            $result['remaining_time'] = 0;
        }

        \Log::debug('퀴즈 가능 여부 결과', ['available' => $result]);
        return $result;
    }

    /**
     * 사용자에게 랜덤 퀴즈를 제공합니다.
     * 티켓이 없으면 예외를 발생시키고,
     * 수행하지 않은 퀴즈가 있으면 그 퀴즈를 반환합니다.
     *
     * @param \Illuminate\Contracts\Auth\Authenticatable $user 현재 사용자
     * @return Quiz|null 퀴즈 객체 또는 null
     * @throws \Exception 티켓이 없는 경우 예외 발생
     */
    public function getRandomQuiz(\Illuminate\Contracts\Auth\Authenticatable $user): ?UserQuiz
    {
        // 아직 수행하지 않은 퀴즈가 있는지 확인
        $incompleteQuiz = UserQuiz::where('user_id', $user->id)
            ->where('is_completed', false)
            ->first();

        if ($incompleteQuiz) {
            return $incompleteQuiz;
        }

        // 랜덤으로 퀴즈 선택
        $quiz = Quiz::inRandomOrder()->first();

        if (!$quiz) {
            throw new \Exception('사용 가능한 퀴즈가 없습니다.');
        }

        // 사용자 퀴즈 레코드 생성
        $userQuiz = UserQuiz::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'is_completed' => false,
            'is_correct' => false,
            'is_advertise' => false,
        ]);

        return $userQuiz;
    }

    /**
     * 퀴즈 정답을 처리합니다.
     * 광고를 시청했는지 확인하고, 포인트를 확률에 따라 부여합니다.
     *
     * @param \Illuminate\Contracts\Auth\Authenticatable $user 현재 사용자
     * @param int $quizId 퀴즈 ID
     * @param string $answer 사용자가 제출한 정답
     * @param bool $watchedAd 광고 시청 여부
     * @return array 결과 정보를 포함한 배열
     * @throws \Exception 처리 중 오류 발생 시
     */
    public function submitQuizAnswer(\Illuminate\Contracts\Auth\Authenticatable $user, int $quizId, bool $correct_answer, bool $watchedAd): array
    {

        if (!$watchedAd) {
            \Log::warning('광고 미시청으로 퀴즈 제출 실패', ['user_id' => $user->id, 'quiz_id' => $quizId]);
            throw new \Exception('광고를 시청해야 정답을 제출할 수 있습니다.');
        }

        $userQuiz = UserQuiz::find($quizId);

        if (!$userQuiz) {
            throw new \Exception('진행 중인 퀴즈를 찾을 수 없습니다.');
        }

        if ($userQuiz->is_completed) {
            throw new \Exception('이미 완료된 퀴즈입니다.');
        }

        $quiz = Quiz::find($userQuiz->quiz_id);

        if (!$quiz) {
            \Log::error('퀴즈를 찾을 수 없음', ['quiz_id' => $quizId]);
            throw new \Exception('퀴즈를 찾을 수 없습니다.');
        }

        // 트랜잭션 시작
        return \DB::transaction(function () use ($user, $quizId, $correct_answer, $quiz, $userQuiz) {
            // 정답 여부 확인
            $isCorrect = $correct_answer == $quiz->correct_answer;
            info('정답 여부', ['is_correct' => $isCorrect]);
            info('정답', ['correct_answer' => $quiz->correct_answer]);
            info('정답', ['user_answer' => $correct_answer]);
            // 포인트 확률표에 따라 포인트 부여
            // $points = $this->calculateRandomPoints($isCorrect);
            if($isCorrect) {
                $points = 3;
            } else {
                $points = 1;
            }

            // 사용자 퀴즈 정보 업데이트
            $userQuiz->update([
                'is_completed' => true,
                'is_correct' => (bool)$isCorrect,
                'is_advertise' => true,
                'completed_at' => now(),
                'reward' => $points,
            ]);

            // 사용자 포인트 업데이트
            $currency = Currency::where('user_id', $user->id)->first();
            $currency->increment('points', $points);

            $this->userActivityStatusRepository->updateQuizAvailability($user->id, false);
            // 커런시 로그에 포인트 획득 기록
            CurrencyLog::create([
                'user_id' => $user->id,
                'status' => 'earn',
                'points' => $points,
                'total_points' => $currency->points,
                'description' => '퀴즈 참여 포인트 획득',
            ]);

            return [
                'success' => true,
                'is_correct' => $isCorrect,
                'correct_answer' => (bool)$quiz->correct_answer,
                'question' => $quiz->question,
                'description' => $quiz->description,
                'points_earned' => $points,
            ];
        });
    }

    /**
     * 확률표에 따라 랜덤 포인트를 계산합니다.
     *
     * @return int 획득한 포인트
     */
    private function calculateRandomPoints(bool $isCorrect): int
    {
        if ($isCorrect) {
            info("정답");
            // 정답일 경우 포인트 확률표 정의
            $probabilityTable = [
                10 => 50, // 10 포인트, 50% 확률
                11 => 15, // 11 포인트, 15% 확률
                12 => 10, // 12 포인트, 10% 확률
                13 => 10, // 13 포인트, 10% 확률
                14 => 6, // 14 포인트, 6% 확률
                15 => 9, // 15 포인트, 9% 확률
            ];
        } else {
            info("오답");
            // 오답일 경우 포인트 확률표 정의
            $probabilityTable = [
                5 => 50, // 5 포인트, 50% 확률
                6 => 15, // 6 포인트, 15% 확률
                7 => 10, // 7 포인트, 10% 확률
                8 => 10, // 8 포인트, 10% 확률
                9 => 6, // 9 포인트, 6% 확률
                10 => 9, // 10 포인트, 9% 확률
            ];
        }

        // 누적 확률 계산
        $cumulativeProbability = [];
        $cumulative = 0;

        foreach ($probabilityTable as $points => $probability) {
            $cumulative += $probability;
            $cumulativeProbability[$points] = $cumulative;
        }

        // 1부터 100 사이의 랜덤 값 생성
        $random = mt_rand(1, 100);

        // 랜덤 값에 따른 포인트 결정
        foreach ($cumulativeProbability as $points => $probability) {
            if ($random <= $probability) {
                return $points;
            }
        }

        // 기본값 (모든 확률이 합쳐서 100%가 되지 않는 경우를 대비)
        return 15;
    }

    /**
     * 특정 카테고리의 퀴즈를 조회합니다.
     *
     * @param int $categoryId
     * @return Collection
     */
    public function getQuizzesByCategory(int $categoryId): Collection
    {
        return Quiz::where('quiz_category_id', $categoryId)->get();
    }

    /**
     * 키워드로 퀴즈를 검색합니다.
     *
     * @param string $keyword
     * @return Collection
     */
    public function searchQuizzes(string $keyword): Collection
    {
        return Quiz::where('question', 'like', "%{$keyword}%")
            ->orWhere('description', 'like', "%{$keyword}%")
            ->orWhere('correct_answer', 'like', "%{$keyword}%")
            ->with('category')
            ->get();
    }

    /**
     * 퀴즈를 생성합니다.
     *
     * @param array $data
     * @return Quiz
     */
    public function createQuiz(array $data): Quiz
    {
        return Quiz::create($data);
    }

    /**
     * 퀴즈를 수정합니다.
     *
     * @param int $id
     * @param array $data
     * @return Quiz
     */
    public function updateQuiz(int $id, array $data): Quiz
    {
        $quiz = Quiz::findOrFail($id);
        $quiz->update($data);

        return $quiz;
    }

    /**
     * 퀴즈를 삭제합니다.
     *
     * @param int $id
     * @return bool
     */
    public function deleteQuiz(int $id): bool
    {
        $quiz = Quiz::findOrFail($id);

        return $quiz->delete();
    }

    /**
     * 퀴즈 카테고리를 생성합니다.
     *
     * @param array $data
     * @return QuizCategory
     */
    public function createCategory(array $data): QuizCategory
    {
        return QuizCategory::create($data);
    }
}
