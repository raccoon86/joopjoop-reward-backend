<?php

namespace App\Services\Mission;

use App\Http\Resources\Api\Mission\MissionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Mission;
use App\Models\User;
use App\Repositories\Attendance\AttendanceMissionRepository;
use App\Repositories\Currency\CurrencyRepository;
use App\Repositories\Mission\MissionRepository;
use App\Repositories\Shop\ShopKeywordRepository;
use App\Repositories\Shop\ShopRepository;
use App\Repositories\User\UserActivityStatusRepository;
use App\Services\AnswerRequest;
use App\Services\Discord\DiscordService;
use App\Services\Invitation\InvitationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use function App\Services\info;
use function App\Services\now;

/**
 * 미션 관련 비즈니스 로직을 처리하는 서비스 클래스
 */
class MissionService
{
    protected MissionRepository $missionRepository;
    protected CurrencyRepository $currencyRepository;
    protected AttendanceMissionRepository $attendanceMissionRepository;
    protected ShopKeywordRepository $shopKeywordRepository;
    protected ShopRepository $shopRepository;
    protected UserActivityStatusRepository $userActivityStatusRepository;
    protected DiscordService $discordService;

    protected InvitationService $invitationService;

    public function __construct(
        ShopRepository              $shopRepository,
        MissionRepository           $missionRepository,
        CurrencyRepository          $currencyRepository,
        AttendanceMissionRepository $attendanceMissionRepository,
        ShopKeywordRepository       $shopKeywordRepository,
        DiscordService              $discordService,
        UserActivityStatusRepository $userActivityStatusRepository,
        InvitationService           $invitationService
    )
    {
        $this->missionRepository = $missionRepository;
        $this->currencyRepository = $currencyRepository;
        $this->attendanceMissionRepository = $attendanceMissionRepository;
        $this->shopKeywordRepository = $shopKeywordRepository;
        $this->shopRepository = $shopRepository;
        $this->discordService = $discordService;
        $this->userActivityStatusRepository = $userActivityStatusRepository;
        $this->invitationService = $invitationService;
    }
    /**
     * 미션을 시작하는 메서드
     *
     * @param User|null $user 사용자 객체
     * @param Request $request HTTP 요청 객체
     * @return JsonResponse
     */
    public function startMission(?User $user, Request $request): JsonResponse
    {
        // 시작 시간 기록
        $startTime = microtime(true);
        $stepLogs = [];

        Log::info('미션 시작 요청', [
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        $userId = $user->id;
        $userIp = $request->ip();

        $totalTodayAcquiredReward = $this->missionRepository->getTotalTodayAcquiredReward($userId);

        // 대기 미션 확인 시간 측정
        $timeBeforePendingCheck = microtime(true);

        // 마지막 미션 완료 시간 확인 (1시간 이내인지 체크하기 위함)
        $latestMission = $this->userActivityStatusRepository->findByUserId($userId);
        if(!$latestMission || $latestMission->last_mission_available_at < Carbon::now()->subHours(1)) {
            $this->userActivityStatusRepository->updateMissionAvailability($userId, true);
            $latestMission = $this->userActivityStatusRepository->findByUserId($userId);
        }

        $isMissionAvailable = $latestMission->is_mission_available;

        $latestMissionTime = isset($latestMission) ? Carbon::parse($latestMission->last_mission_available_at) : null;
        $now = Carbon::now();
        $remainingTime = $latestMissionTime ? $latestMissionTime->diffInMinutes($now) : 0;
        $remainingTime = 60 - floor($remainingTime);

        if ($isMissionAvailable === false) {
            // 비행기 미션이 완료되었고, 1시간 이내라면 남은 시간과, 획득한 포인트, 유저 포인트를 반환
            $result = [
                'is_mission' => false,
                'is_completed' => false,
                'is_airplane' => false,
                'currency' => $user->currency->points,
                'mission_id' => null,
                'type' => null,
                'remaining_time' => $remainingTime < 0 ? 0 : $remainingTime,
                'shop_name' => null,
                'total_today_acquired_reward' => $totalTodayAcquiredReward,
            ];
            return ApiResponse::success($result);
        }

        $pendingMission = $this->missionRepository->getLatestMission($userId);
        $now = Carbon::now();
        $pendingMissionTime = isset($pendingMission) ? Carbon::parse($pendingMission->created_at) : null;
        $remainingTime = isset($pendingMissionTime) ? $pendingMissionTime->diffInMinutes($now) : 0;
        $remainingTime = 60 - floor($remainingTime);
        $isWithinOneHour = $remainingTime <= 0;
        if ($pendingMission && $pendingMission->is_completed === false && $pendingMission->missionType->id !== 5 && !$isWithinOneHour) {
            // 미션이 완료되지 않았고, 1시간이내 라면 미션 부여
            info('미션이 완료되지 않았고, 1시간이내 라면 미션 부여', ['pending_mission' => $pendingMission]);
            $result = [
                'is_mission' => true,
                'is_completed' => false,
                'is_airplane' => $pendingMission->mission_type_id === 5,
                'currency' => $user->currency->points,
                'mission_id' => $pendingMission->id,
                'type' => $pendingMission->missionType->name,
                'remaining_time' => $remainingTime,
                'shop_name' => $pendingMission->shop_id === 0 ? '비행기' : $pendingMission->shop->name,
                'total_today_acquired_reward' => $totalTodayAcquiredReward,
            ];

            $stepLogs['pending_mission_check'] = round((microtime(true) - $timeBeforePendingCheck) * 1000, 2);

            $totalTime = round((microtime(true) - $startTime) * 1000, 2);
            Log::info('미션 시작 API (기존 미션) 성능 로그', [
                'total_time_ms' => $totalTime,
                'steps' => $stepLogs
            ]);

            return ApiResponse::success($result);
        } else if ($pendingMission && $pendingMission->is_completed === false && $pendingMission->missionType->id !== 5 && $isWithinOneHour) {
            $this->missionRepository->updateMission($pendingMission->id, [
                'expired_at' => now(),
            ]);
        }

        $stepLogs['pending_mission_check'] = round((microtime(true) - $timeBeforePendingCheck) * 1000, 2);

        // 미션 가맹점 조회 시간 측정
        $timeBeforeGetShop = microtime(true);
        $getMissionShop = $this->missionRepository->getMissionShop($userId, $userIp);
        Log::debug('미션 가맹점 조회', ['get_mission_shop' => $getMissionShop]);
        $stepLogs['get_mission_shop'] = round((microtime(true) - $timeBeforeGetShop) * 1000, 2);

        if (!$getMissionShop) {
            $result = [
                'is_mission' => false,
                'is_completed' => true,
                'is_airplane' => false,
                'currency' => $user->currency->points,
                'mission_id' => null,
                'type' => null,
                'remaining_time' => 0,
                'shop_name' => null,
                'total_today_acquired_reward' => $totalTodayAcquiredReward,
            ];
            return ApiResponse::success($result);
        }

        $shopId = $getMissionShop->id;
        $mission = $this->missionRepository->createMission($shopId, $user, $userIp);
        Log::debug('미션 생성', ['mission_id' => $mission]);
        // 미션 로그 기록 시간 측정
        $timeBeforeLogMission = microtime(true);
        $this->missionRepository->logUserMission($user, $mission, 'start', $request);
        $stepLogs['log_mission'] = round((microtime(true) - $timeBeforeLogMission) * 1000, 2);
        $this->userActivityStatusRepository->updateMissionAvailability($userId, true);
        $result = [
            'is_mission' => true,
            'is_completed' => false,
            'is_airplane' => $mission->mission_type_id === 5,
            'currency' => $user->currency->points,
            'mission_id' => $mission->id,
            'type' => $mission->missionType->name,
            'remaining_time' => 0,
            'shop_name' => $mission->shop_id == 0 ? '비행기' : $mission->shop->name,
            'total_today_acquired_reward' => $totalTodayAcquiredReward
        ];

        $totalTime = round((microtime(true) - $startTime) * 1000, 2);
        Log::info('미션 시작 API (새 미션) 성능 로그', [
            'total_time_ms' => $totalTime,
            'steps' => $stepLogs
        ]);

        return ApiResponse::success($result);
    }

    public function detailMission(int $mission_id): JsonResponse
    {
        Log::debug('Fetching mission details', ['mission_id' => $mission_id]);

        $mission = $this->missionRepository->getMissionById($mission_id);
        if (!$mission) {
            Log::warning('Mission not found', ['mission_id' => $mission_id]);
            return ApiResponse::fail(null, '유효하지 않은 미션입니다.');
        }
        return ApiResponse::success(new MissionResource($mission));
    }


    public function getAirplaneMissionAjeGagMission(): JsonResponse
    {
        $quizList = [
            [
                "gag_id" => 1,
                "question" => "오리가 얼면?",
                "answer" => "언덕"
            ],
            [
                "gag_id" => 2,
                "question" => "9가 자기소개를 하면?",
                "answer" => "전구"
            ],
            [
                "gag_id" => 3,
                "question" => "우유가 넘어지면?",
                "answer" => "아야"
            ],
            [
                "gag_id" => 4,
                "question" => "아몬드가 죽으면?",
                "answer" => "다이아몬드"
            ],
            [
                "gag_id" => 5,
                "question" => "석유의 유통기한은?",
                "answer" => "오일"
            ],
            [
                "gag_id" => 6,
                "question" => "깨가 죽으면?",
                "answer" => "주근깨"
            ],
            [
                "gag_id" => 7,
                "question" => "토끼가 쓰는 빗은?",
                "answer" => "래빗"
            ],
            [
                "gag_id" => 8,
                "question" => "세상에서 가장 쉬운 숫자는?",
                "answer" => "십구만"
            ],
            [
                "gag_id" => 9,
                "question" => "동생이 형의 말을 잘 따르면?",
                "answer" => "형광펜"
            ],
            [
                "gag_id" => 10,
                "question" => "꽃가게 사장이 제일 싫어하는 나라는?",
                "answer" => "시드니"
            ],
            [
                "gag_id" => 11,
                "question" => "비가 1시간 동안 내리면?",
                "answer" => "추적 60분"
            ],
            [
                "gag_id" => 12,
                "question" => "전 세계에서 가장 싸움을 좋아하는 나라는?",
                "answer" => "칠레"
            ],
            [
                "gag_id" => 13,
                "question" => "항상 미안한 동물은?",
                "answer" => "오소리"
            ],
            [
                "gag_id" => 14,
                "question" => "가장 인기 있는 벌레는?",
                "answer" => "스타벅스"
            ],
            [
                "gag_id" => 15,
                "question" => "둘리가 다니는 고등학교 이름은?",
                "answer" => "빙하타고"
            ],
            [
                "gag_id" => 16,
                "question" => "차가 울면?",
                "answer" => "잉카"
            ],
            [
                "gag_id" => 17,
                "question" => "무가 울면?",
                "answer" => "무뚝뚝"
            ],
            [
                "gag_id" => 18,
                "question" => "소가 이기면?",
                "answer" => "우승"
            ],
            [
                "gag_id" => 19,
                "question" => "용이 놀라면?",
                "answer" => "띠용"
            ],
            [
                "gag_id" => 20,
                "question" => "다정함의 반대말은?",
                "answer" => "선택장애"
            ],
            [
                "gag_id" => 21,
                "question" => "사람 몸무게가 가장 많이 나갈 때는?",
                "answer" => "철들 때"
            ],
            [
                "gag_id" => 22,
                "question" => "이 세상에서 가장 무서운 전화는?",
                "answer" => "무선 전화"
            ],
            [
                "gag_id" => 23,
                "question" => "소가 노래하면?",
                "answer" => "소송"
            ],
            [
                "gag_id" => 24,
                "question" => "자가용의 반대말은?",
                "answer" => "커용"
            ],
            [
                "gag_id" => 25,
                "question" => "달에서 쓰는 언어는?",
                "answer" => "문어"
            ],
            [
                "gag_id" => 26,
                "question" => "경찰서가 많이 불 나는 나라는?",
                "answer" => "불란서"
            ],
            [
                "gag_id" => 27,
                "question" => "지루하고 재미없는 중학교 이름은?",
                "answer" => "로딩중학교"
            ],
            [
                "gag_id" => 28,
                "question" => "돌잔치를 영어로 하면?",
                "answer" => "락 페스티벌"
            ],
            [
                "gag_id" => 29,
                "question" => "하느님이 버스에서 내리면서 하는 말은?",
                "answer" => "신내림"
            ],
            [
                "gag_id" => 30,
                "question" => "오이가 무를 치면?",
                "answer" => "오이무침"
            ],
            [
                "gag_id" => 31,
                "question" => "있을 수도 있고 없을 수도 있는 섬은?",
                "answer" => "아마도 섬"
            ],
            [
                "gag_id" => 32,
                "question" => "논리적인 사람이 총을 쏘면?",
                "answer" => "타당타당"
            ],
            [
                "gag_id" => 33,
                "question" => "물고기가 싫어하는 물은?",
                "answer" => "그물"
            ],
            [
                "gag_id" => 34,
                "question" => "미국에 비가 내리면?",
                "answer" => "USB"
            ],
            [
                "gag_id" => 35,
                "question" => "왕이 넘어지면?",
                "answer" => "킹콩"
            ],
            [
                "gag_id" => 36,
                "question" => "공이 웃으면?",
                "answer" => "풋볼"
            ],
            [
                "gag_id" => 37,
                "question" => "숲속에서 자라는 것 중 가장 야한 것은?",
                "answer" => "버섯"
            ],
            [
                "gag_id" => 38,
                "question" => "딸기가 회사에서 잘리면?",
                "answer" => "딸기시럽"
            ],
            [
                "gag_id" => 39,
                "question" => "세상에서 제일 뜨거운 과일은?",
                "answer" => "천도복숭아"
            ],
            [
                "gag_id" => 40,
                "question" => "아이가 아홉 명이면?",
                "answer" => "아이구"
            ],
            [
                "gag_id" => 41,
                "question" => "소가 웃으면?",
                "answer" => "우하하"
            ],
            [
                "gag_id" => 42,
                "question" => "우유가 웃으면?",
                "answer" => "빙그레"
            ],
            [
                "gag_id" => 43,
                "question" => "개가 사람을 가르치면?",
                "answer" => "개인 지도"
            ],
            [
                "gag_id" => 44,
                "question" => "제일 폭발하기 쉬운 나라는?",
                "answer" => "부탄"
            ],
            [
                "gag_id" => 45,
                "question" => "새우가 주인공인 드라마?",
                "answer" => "대하드라마"
            ],
            [
                "gag_id" => 46,
                "question" => "신사가 자기소개할 때 쓰는 말?",
                "answer" => "신사임당"
            ],
            [
                "gag_id" => 47,
                "question" => "한 입 베어먹은 사과?",
                "answer" => "파인애플"
            ],
            [
                "gag_id" => 48,
                "question" => "왕이 가면?",
                "answer" => "바이킹"
            ],
            [
                "gag_id" => 49,
                "question" => "높은 곳에서 아기를 낳으면?",
                "answer" => "하이에나"
            ],
            [
                "gag_id" => 50,
                "question" => "고기를 먹을 때마다 따라오는 개?",
                "answer" => "이쑤시개"
            ],
            [
                "gag_id" => 51,
                "question" => "추장보다 높은 사람?",
                "answer" => "고추장"
            ],
            [
                "gag_id" => 52,
                "question" => "불에 태운 국사책을 세 글자로 하면?",
                "answer" => "불국사"
            ],
            [
                "gag_id" => 53,
                "question" => "이상한 사람들만 가는 곳?",
                "answer" => "치과"
            ],
            [
                "gag_id" => 54,
                "question" => "할아버지가 좋아하는 돈?",
                "answer" => "할머니"
            ],
            [
                "gag_id" => 55,
                "question" => "세 사람만 탈 수 있는 차?",
                "answer" => "인삼차"
            ],
            [
                "gag_id" => 56,
                "question" => "차를 발로 차면?",
                "answer" => "카놀라유"
            ],
            [
                "gag_id" => 57,
                "question" => "오리를 생으로 먹으면?",
                "answer" => "회오리"
            ],
            [
                "gag_id" => 58,
                "question" => "원숭이를 불에 구우면?",
                "answer" => "구운몽"
            ],
            [
                "gag_id" => 59,
                "question" => "제일 억울한 도형은?",
                "answer" => "원통"
            ],
            [
                "gag_id" => 60,
                "question" => "발이 두 개 달린 소?",
                "answer" => "이발소"
            ],
            [
                "gag_id" => 61,
                "question" => "물고기의 반대말?",
                "answer" => "불고기"
            ],
            [
                "gag_id" => 62,
                "question" => "처음 만나는 소가하는 말?",
                "answer" => "반갑소"
            ],
            [
                "gag_id" => 63,
                "question" => "김이 빠지면?",
                "answer" => "김치"
            ],
            [
                "gag_id" => 64,
                "question" => "고양이가 머리를 하면?",
                "answer" => "미용~ 미용~"
            ],
            [
                "gag_id" => 65,
                "question" => "산타할아버지가 가장 싫어하는 차는?",
                "answer" => "싼타페"
            ],
            [
                "gag_id" => 66,
                "question" => "엄마가 도둑질하면?",
                "answer" => "모서리"
            ],
            [
                "gag_id" => 67,
                "question" => "오리가 조용히 말하면?",
                "answer" => "덕수궁"
            ],
            [
                "gag_id" => 68,
                "question" => "물리치료를 받는 이유는?",
                "answer" => "병을 물리치려고"
            ],
            [
                "gag_id" => 69,
                "question" => "강아지가 짖는 걸 보고 하는 말은?",
                "answer" => "지져쓰"
            ],
            [
                "gag_id" => 70,
                "question" => "비가 자기소개 할 때 하는 말은?",
                "answer" => "나비야"
            ],
            [
                "gag_id" => 71,
                "question" => "텔레토비에서 뽀가 떠나면?",
                "answer" => "뽀빠이"
            ],
            [
                "gag_id" => 72,
                "question" => "도둑이 가장 싫어하는 아이스크림은?",
                "answer" => "누가바"
            ],
            [
                "gag_id" => 73,
                "question" => "호주의 돈은?",
                "answer" => "호주머니"
            ],
            [
                "gag_id" => 74,
                "question" => "세상에서 가장 장사를 잘 하는 동물은?",
                "answer" => "판다"
            ],
            [
                "gag_id" => 75,
                "question" => "'당신은 비를 아십니까?'를 네 글자로 줄이면?",
                "answer" => "너비아니"
            ],
            [
                "gag_id" => 76,
                "question" => "광부가 가장 많은 나라는?",
                "answer" => "케냐"
            ],
            [
                "gag_id" => 77,
                "question" => "자동차를 툭하고 치면?",
                "answer" => "카톡"
            ],
            [
                "gag_id" => 78,
                "question" => "다리미가 좋아하는 음식은?",
                "answer" => "피자"
            ],
            [
                "gag_id" => 79,
                "question" => "뽑으면 우는 식물은?",
                "answer" => "우엉"
            ],
            [
                "gag_id" => 80,
                "question" => "화장실에서 금방 나온 사람은?",
                "answer" => "일본사람"
            ],
            [
                "gag_id" => 81,
                "question" => "바나나가 웃으면?",
                "answer" => "바나나킥"
            ],
            [
                "gag_id" => 82,
                "question" => "정말 큰 학은?",
                "answer" => "대학"
            ],
            [
                "gag_id" => 83,
                "question" => "사과가 웃으면?",
                "answer" => "풋사과"
            ],
            [
                "gag_id" => 84,
                "question" => "펭귄이 다니는 중학교는?",
                "answer" => "냉방중"
            ],
            [
                "gag_id" => 85,
                "question" => "병아리가 잘 먹는 약은?",
                "answer" => "삐약"
            ],
            [
                "gag_id" => 86,
                "question" => "세상에서 가장 가난한 왕은?",
                "answer" => "최저임금"
            ],
            [
                "gag_id" => 87,
                "question" => "가수들이 제일 싫어하는 날은?",
                "answer" => "목요일"
            ],
            [
                "gag_id" => 88,
                "question" => "전쟁이 제일 싫은 동물은?",
                "answer" => "평화주의자"
            ],
            [
                "gag_id" => 89,
                "question" => "세상에서 가장 착한 버섯은?",
                "answer" => "송이버섯(善이버섯)"
            ],
            [
                "gag_id" => 90,
                "question" => "술이 좋아하는 운동은?",
                "answer" => "맥주스"
            ],
            [
                "gag_id" => 91,
                "question" => "세상에서 가장 배가 부른 동물은?",
                "answer" => "수달"
            ],
            [
                "gag_id" => 92,
                "question" => "식인종들이 가장 싫어하는 사람은?",
                "answer" => "채식주의자"
            ],
            [
                "gag_id" => 93,
                "question" => "세상에서 가장 성격 좋은 피자는?",
                "answer" => "착한피자"
            ],
            [
                "gag_id" => 94,
                "question" => "의사들이 제일 싫어하는 음식은?",
                "answer" => "삐짜"
            ],
            [
                "gag_id" => 95,
                "question" => "세상에서 가장 빠른 떡볶이는?",
                "answer" => "헐레벌떡볶이"
            ],
            [
                "gag_id" => 96,
                "question" => "가장 멋있는 감자는?",
                "answer" => "패션감자"
            ],
            [
                "gag_id" => 97,
                "question" => "세상에서 가장 슬픈 고기는?",
                "answer" => "우육"
            ],
            [
                "gag_id" => 98,
                "question" => "전기가 가장 싫어하는 전기용품은?",
                "answer" => "전기밥솥(전기가 밥솥)"
            ],
            [
                "gag_id" => 99,
                "question" => "세상에서 가장 뜨거운 술은?",
                "answer" => "데킬라"
            ],
            [
                "gag_id" => 100,
                "question" => "할아버지가 좋아하는 폭포는?",
                "answer" => "나이아가라"
            ]
        ];
        $randomQuiz = Arr::random($quizList);
        return ApiResponse::success([
            'quiz' => $randomQuiz['question'],
            'answer' => $randomQuiz['answer'],
        ]);
    }

    /**
     * 미션 정답을 제출합니다.
     *
     * @param User $user
     * @param AnswerRequest $request
     * @return JsonResponse
     */
    public function submitAnswer(User $user, Request $request): JsonResponse
    {
        $missionId = $request->get('mission_id');
        $answer = $request->get('user_answer');

        $mission = $this->missionRepository->getMissionById($missionId);
        if (!$mission || !$mission instanceof Mission) {
            return ApiResponse::fail(null, '유효하지 않은 미션입니다.');
        }

        if ($mission->is_completed) {
            return ApiResponse::fail(null, '이미 완료한 미션입니다.');
        }

        if (!$request->is_place && empty($answer)) {
            return ApiResponse::fail(null, '정답을 입력해주세요.');
        }

        $isCorrect = $request->is_place ? true : $this->checkAnswer($mission, $answer);

        if ($isCorrect) {
            try {
                DB::beginTransaction();

                $this->currencyRepository->rewardUserPoints($user, $mission);
                $this->missionRepository->updateMissionCounts($mission);
                $this->missionRepository->updateMissionCompletion($mission, $request);
                $this->missionRepository->logUserMission($user, $mission, 'success', $request);

                $attendanceMission = $this->attendanceMissionRepository->getGeneralMissionByUserId($user->id);
                if ($attendanceMission) {
                    if ($attendanceMission->complete_mission_count + 1 == $attendanceMission->target_mission_count) {
                        $attendanceMission->complete_mission_count += 1;
                        $attendanceMission->status = 'success';
                        $attendanceMission->save();
                    } else {
                        $attendanceMission->complete_mission_count += 1;
                        $attendanceMission->save();
                    }
                }

                $completedTodayMissionCount = $this->missionRepository->getCompletedTodayMissionCount($user->id);
                $isStampMission = false;
                // 미션 완료 횟수에 따라 다른 쿨타임 적용
                // 10/30/50번째 미션과 20/40/60번째 미션에 대해 다른 처리
                if ($completedTodayMissionCount > 0) {
                    if ($completedTodayMissionCount == 10) {
                        $isStampMission = true;
                    }

                    // // 10, 30, 50번째 미션인 경우
                    // if ($completedTodayMissionCount % 30 == 0) {
                    //     $this->userActivityStatusRepository->updateMissionAvailability($user->id, false);
                    //     Log::info('30번째 미션 완료로 쿨타임 적용', ['user_id' => $user->id, 'mission_count' => $completedTodayMissionCount]);
                    // }
                }

                // 초대자에게 포인트 지급 (초대 포인트 서비스 사용)
                try {
                    $this->invitationService->rewardInviterForMissionCompletion($user, $mission);
                } catch (\Exception $e) {
                    Log::error('초대자 보상 지급 중 오류 발생', [
                        'error' => $e->getMessage(),
                        'user_id' => $user->id,
                        'mission_id' => $mission->id
                    ]);
                    // 초대자 보상 실패는 미션 완료에 영향을 주지 않음
                }

                DB::commit();

                $todayReward = $this->missionRepository->getTotalTodayAcquiredReward($user->id);
                $missionReward = $this->missionRepository->getMissionReward($mission);
                $result = [
                    'mission_id' => $mission->id,
                    'today_reward' => $todayReward,
                    'mission_reward' => $missionReward,
                    'is_stamp_mission' => $isStampMission,
                ];

                return ApiResponse::success($result);
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error('미션 정답 제출 중 오류 발생: ' . $e->getMessage(), [
                    'user_id' => $user->id,
                    'mission_id' => $mission->id,
                    'exception' => $e
                ]);
                return ApiResponse::fail(null, '미션 처리 중 오류가 발생했습니다.');
            }
        } else {
            $this->missionRepository->logUserMission($user, $mission, 'fail', $request);
            return ApiResponse::fail(null, '정답이 틀렸습니다.');
        }
    }

    private function checkAnswer(Mission $mission, string $userAnswer): bool
    {

        // userAnswer이 비어있거나 null인 경우 false 반환
        if (empty($userAnswer)) {
            return false;
        }

        return $mission->correct_answer === $userAnswer;
    }

    public function checkIpChange(User $user, string $currentIp, Request $request): JsonResponse
    {
        Log::debug('Checking IP change', ['user_id' => $user->id, 'current_ip' => $currentIp]);

        $completedMissions = $this->missionRepository->getCompletedMissionsToday($user->id);
        $previousIp = end($completedMissions);
        $ipChanged = in_array($currentIp, $completedMissions);

        Log::debug('IP change result', [
            'previous_ip' => $previousIp,
            'current_ip' => $currentIp,
            'ip_changed' => $ipChanged
        ]);

        if ($ipChanged) {
            Log::info('IP not changed', ['user_id' => $user->id]);
            return ApiResponse::fail([
                'ip_changed' => $ipChanged,
                'previous_ip' => $previousIp,
                'current_ip' => $currentIp,
            ], 'IP가 변경되지 않았습니다.');
        } else {
            $mission = $this->missionRepository->getMissionById($request->mission_id);
            $mission->update([
                'completed_at' => now(),
            ]);

            // $this->userActivityStatusRepository->updateMissionAvailability($user->id, false);
            $this->missionRepository->updateMissionCompletion($mission, $request);
            $this->currencyRepository->rewardUserPoints($user, $mission);
            $todayReward = $this->missionRepository->getTotalTodayAcquiredReward($user->id);
            $this->missionRepository->logUserMission($user, $mission, 'success', $request);
            $result['today_reward'] = $todayReward;
            $result['mission_reward'] = 5;
            $result['message'] = 'IP가 변경되었습니다. 5 포인트가 지급되었습니다';
            return ApiResponse::success($result);
        }
    }

    public function checkWifi(User $user, Request $request): JsonResponse
    {
        $isWifi = $request->is_wifi;

        $todayGeneralMissionCount = $this->missionRepository->getTodayGeneralMissionCount($user, $request);

        if ($todayGeneralMissionCount < 1 && $isWifi) {
            $isProcessMissionByWifi = true;
        } else {
            $isProcessMissionByWifi = false;
        }
        if ($isProcessMissionByWifi) {
            return ApiResponse::fail(null, '와이파이를 끄셔야 생성 가능합니다');
        } else {
            return ApiResponse::success('미션 가능합니다');
        }
    }

    public function updateMissionReport(Request $request): void
    {
        $user = Auth::user();
        $mission = $this->missionRepository->getMissionById($request->mission_id);

        if ($mission) {
            $this->missionRepository->updateMissionReport($request);
            $this->missionRepository->logUserMission($user, $mission, 'report', $request);

            $shopKeyword = $this->shopKeywordRepository->findById($mission->keyword_id);
            $shop = $this->shopRepository->findById($shopKeyword->shop_id);
            if ($shopKeyword) {
                $missionReportCount = $shopKeyword->report_count;

                if ($missionReportCount === 5) {
                    $this->discordService->sendKeywordReportNotification($user, $shop, $shopKeyword->name, $shopKeyword->is_active);
                } else if ($missionReportCount == 30) {
                    $shopKeyword->is_active = 0;
                    $shop->mission_active_status = 'paused';
                    $shop->save();
                    $this->discordService->sendKeywordReportNotification($user, $shop, $shopKeyword->name, $shopKeyword->is_active);
                }
                $shopKeyword->is_report = 1;
                $shopKeyword->report_count += 1;
                $shopKeyword->save();
            }
        }
    }
}
