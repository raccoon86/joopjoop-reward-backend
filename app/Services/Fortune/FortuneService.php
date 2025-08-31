<?php

declare(strict_types=1);

namespace App\Services\Fortune;

use App\Models\Fortune;
use App\Repositories\Fortune\FortuneRepository;
use App\Services\Currency\CurrencyService;
use Exception;
use Illuminate\Support\Facades\Log;
use OpenAI;
use function App\Services\auth;
use function App\Services\env;

class FortuneService
{
    private const MAX_RETRIES = 3;
    private const RETRY_DELAY = 1; // seconds
    private const GPT_4O = 'gpt-4o';
    private const GPT_3_5_TURBO = 'gpt-3.5-turbo';

    private $fortuneRepository;
    private $currencyService;

    public function __construct(
        FortuneRepository $fortuneRepository,
        CurrencyService $currencyService
    ) {
        $this->fortuneRepository = $fortuneRepository;
        $this->currencyService = $currencyService;
    }

    public function checkFortune(int $userId): bool
    {
        return $this->fortuneRepository->checkFortune($userId);
    }

    public function getSajuReading(
        string $user_name,
        string $birthdate,
        string $lunar_birthdate,
        ?string $birthTime,
        string $gender,
        int $is_leap_month,
        string $model = self::GPT_4O,
    ): array
    {
        $attempts = 0;
        $error = null;
        $user = auth()->user();
        $userId = $user->id;

        while ($attempts < self::MAX_RETRIES) {
            try {
                $attempts++;
                $result = $this->attemptSajuReading($user_name, $birthdate, $lunar_birthdate, $birthTime, $gender, $is_leap_month, $model);

                if ($this->isValidFortuneData($result)) {
                    \DB::beginTransaction();
                    try {
                        $this->saveFortuneResult($userId, $result);
                        $this->currencyService->usePoints($user, 30, '오늘의 운세');
                        \DB::commit();
                        return $result;
                    } catch (Exception $e) {
                        \DB::rollBack();
                        Log::error("사주 결과 저장 및 포인트 차감 실패: " . $e->getMessage());
                        throw $e;
                    }
                }

                Log::info("사주 데이터 형식이 올바르지 않습니다. 재시도 {$attempts}/" . self::MAX_RETRIES);

            } catch (Exception $e) {
                $error = $e;
                Log::error("사주 읽기 실패. 재시도 {$attempts}/" . self::MAX_RETRIES . ": " . $e->getMessage());
            }

            if ($attempts < self::MAX_RETRIES) {
                sleep(self::RETRY_DELAY);
            }
        }

        return $this->getDefaultResponse($error);
    }
    public function getSajuReadingByUserId(int $userId): ?Fortune
    {
        return $this->fortuneRepository->findByUserIdWithTodayFortune($userId);
    }
    private function saveFortuneResult(int $userId, array $result): void
    {
        $this->fortuneRepository->create([
            'user_id' => $userId,
            'total_fortune' => $result['totalFortune'] ?? null,
            'love_fortune' => $result['loveFortune'] ?? null,
            'health_fortune' => $result['healthFortune'] ?? null,
            'wealth_fortune' => $result['wealthFortune'] ?? null,
            'family_fortune' => $result['familyFortune'] ?? null,
            'gpt_model' => $result['model'] ?? null,
            'prompt_tokens' => $result['usage']['promptTokens'] ?? 0,
            'completion_tokens' => $result['usage']['completionTokens'] ?? 0,
            'total_tokens' => $result['usage']['totalTokens'] ?? 0
        ]);
    }

    private function attemptSajuReading(
        string $user_name,
        string $birthdate,
        string $lunar_birthdate,
        ?string $birthTime,
        string $gender,
        int $is_leap_month,
        string $model = self::GPT_4O
    ): array
    {
        $gender = $gender === 'male' ? '남자' : '여자';
        $leap_month = $is_leap_month === 1 ? '윤달' : '평달';
        $birthTime = isset($birthTime) ? $birthTime : '생시 미상';
        ini_set('max_execution_time', 100);

        $yourApiKey = env('OPENAI_API_KEY');
        $client = OpenAI::client($yourApiKey);

        if (!in_array($model, [self::GPT_4O, self::GPT_3_5_TURBO])) {
            $model = self::GPT_4O;
        }

        $fortuneResponse = $client->chat()->create([
            'model' => $model,
            'max_tokens' => 3000,
            'messages' => [
                ['role' => 'system', 'content' => '너는 사주팔자 전문가야. 사용자가 입력한 생년월일과 시간을 바탕으로 만세력을 계산해줘.
                    출력 형식
                    1. 음력 변환 결과: 해당 날짜의 음력 변환 (음력 날짜 및 윤달 여부 포함)
                    2. 천간-지지(간지) 조합: 연주, 월주, 일주, 시주 계산
                    3. 오행 분석: 각 기둥의 오행(목, 화, 토, 금, 수) 표시
                    4. 격국 분석(사주의 기본적인 특징 및 기운)그리고 만세력을 기반으로 최종 출력 되어야 할 데이터는 다음과 같아

                    오늘의 운세 총운(totalFortune)
                    애정운(loveFortune)
                    건강운(healthFortune)
                    재물운(wealthFortune)
                    가족운(familyFortune)

                    정확한 사주팔자 해석을 위해 전문적인 자세하게 분석을 해주고
                    결과값 각각의 길이는 공백 미포함 최소 300자 최대 500자 미만으로 해줘
                    출력 형식은 아래 json 형식으로 출력해줘

                    today_fortune = {
                        "totalFortune": "결과값",
                        "loveFortune": "결과값",
                        "healthFortune": "결과값",
                        "wealthFortune": "결과값",
                        "familyFortune": "결과값"
                    }

                    모든 답변은 해요체로 부탁해'],
                ['role' => 'user', 'content' => "이름 : {$user_name}, 양력:{$birthdate}, 음력:{$lunar_birthdate}, {$leap_month}, 생시 : {$birthTime}"],
            ],
        ]);

        $content = $fortuneResponse->choices[0]->message->content;
        $usage = [
            'promptTokens' => $fortuneResponse->usage->promptTokens,
            'completionTokens' => $fortuneResponse->usage->completionTokens,
            'totalTokens' => $fortuneResponse->usage->totalTokens
        ];

        preg_match('/\{.*\}/s', $content, $matches);
        if (empty($matches)) {
            throw new Exception("사주 데이터를 파싱할 수 없습니다.");
        }

        $jsonStr = $matches[0];
        $jsonData = json_decode($jsonStr, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON 파싱 오류: " . json_last_error_msg());
        }

        return [
            'totalFortune' => $jsonData['totalFortune'] ?? null,
            'loveFortune' => $jsonData['loveFortune'] ?? null,
            'healthFortune' => $jsonData['healthFortune'] ?? null,
            'wealthFortune' => $jsonData['wealthFortune'] ?? null,
            'familyFortune' => $jsonData['familyFortune'] ?? null,
            'model' => $model,
            'usage' => $usage
        ];
    }

    private function isValidFortuneData(?array $data): bool
    {
        if (!$data) {
            return false;
        }

        $requiredKeys = [
            'totalFortune',
            'loveFortune',
            'healthFortune',
            'wealthFortune',
            'familyFortune'
        ];

        foreach ($requiredKeys as $key) {
            if (!isset($data[$key]) || empty($data[$key])) {
                return false;
            }
        }

        return true;
    }

    private function getDefaultResponse(?Exception $error): array
    {
        $errorMessage = $error ? $error->getMessage() : "최대 재시도 횟수를 초과했습니다.";
        Log::error("사주 읽기 실패: " . $errorMessage);

        return [
            'totalFortune' => "오늘은 평범한 하루가 될 것 같아요. 특별한 일은 없지만, 소소한 행복을 찾아보세요.",
            'loveFortune' => "사랑은 때로는 기다림이 필요해요. 조급해하지 말고 자연스럽게 흘러가도록 두세요.",
            'healthFortune' => "건강에 특별한 문제는 없지만, 규칙적인 생활과 적당한 운동을 잊지 마세요.",
            'wealthFortune' => "재물운은 보통이에요. 큰 지출은 피하고 계획적인 소비를 하는 것이 좋겠어요.",
            'familyFortune' => "가족과의 소통이 중요한 날이에요. 작은 대화로도 큰 이해를 얻을 수 있어요.",
            'error' => $errorMessage,
            'model' => 'fallback',
            'usage' => [
                'promptTokens' => 0,
                'completionTokens' => 0,
                'totalTokens' => 0
            ]
        ];
    }

    /**
     * 두 가지 모델(gpt-4o와 gpt-3.5-turbo)로 사주 풀이를 동시에 실행하고 비교합니다.
     *
     * @param string $birthdate 생년월일
     * @param string $birthTime 태어난 시간
     * @param string $gender 성별
     * @return array 두 모델의 결과를 포함한 배열
     */
    public function compareSajuReadings(
        string $birthdate,
        string $birthTime,
        string $gender
    ): array {

        $userId = auth()->check() ? auth()->user()->id : null;

        // gpt-4o 모델로 사주 풀이 실행
        $gpt4oResult = $this->getSajuReading($birthdate, $birthTime, $gender, self::GPT_4O, $userId);

        // gpt-3.5-turbo 모델로 사주 풀이 실행
        $gpt35Result = $this->getSajuReading($birthdate, $birthTime, $gender, self::GPT_3_5_TURBO, $userId);

        return [
            'gpt4o' => $gpt4oResult,
            'gpt35turbo' => $gpt35Result,
            'comparison' => [
                'totalFortune' => [
                    'gpt4o' => $gpt4oResult['totalFortune'],
                    'gpt35turbo' => $gpt35Result['totalFortune'],
                ],
                'loveFortune' => [
                    'gpt4o' => $gpt4oResult['loveFortune'],
                    'gpt35turbo' => $gpt35Result['loveFortune'],
                ],
                'healthFortune' => [
                    'gpt4o' => $gpt4oResult['healthFortune'],
                    'gpt35turbo' => $gpt35Result['healthFortune'],
                ],
                'wealthFortune' => [
                    'gpt4o' => $gpt4oResult['wealthFortune'],
                    'gpt35turbo' => $gpt35Result['wealthFortune'],
                ],
                'familyFortune' => [
                    'gpt4o' => $gpt4oResult['familyFortune'],
                    'gpt35turbo' => $gpt35Result['familyFortune'],
                ],
                'tokenUsage' => [
                    'gpt4o' => $gpt4oResult['usage'],
                    'gpt35turbo' => $gpt35Result['usage'],
                ]
            ]
        ];
    }
}
