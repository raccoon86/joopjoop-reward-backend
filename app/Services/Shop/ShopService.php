<?php

declare(strict_types=1);

namespace App\Services\Shop;

use App\Http\Resources\Admin\Shop\ShopContractResource;
use App\Http\Resources\Admin\Shop\ShopDetailResource;
use App\Models\Shop;
use App\Repositories\Mission\MissionRepository;
use App\Repositories\Mission\MissionStatisticRepository;
use App\Repositories\Shop\ShopContractRepository;
use App\Repositories\Shop\ShopKeywordRepository;
use App\Repositories\Shop\ShopRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use function App\Services\collect;

class ShopService
{
    // 방문 키워드 최대 개수
    private const MAX_VISIT_KEYWORDS = 5;

    // 저장 키워드 최대 개수
    private const MAX_SAVE_KEYWORDS = 5;

    public function __construct(
        private readonly ShopRepository $shopRepository,
        private readonly ShopKeywordRepository $shopKeywordRepository,
        private readonly MissionRepository $missionRepository,
        private readonly MissionStatisticRepository $missionStatisticRepository,
        private readonly ShopContractRepository $shopContractRepository,
    ) {}

    public function store(array $data): Shop
    {
        return DB::transaction(function () use ($data) {
            // Repository를 통해 Shop 생성
            $shop = $this->shopRepository->create([
                'name' => $data['name'],
                'shop_type_id' => $data['shop_type_id'] ?? 1,
                'address' => $data['address'],
                'phone_number' => $data['phone_number'],
                'place_id' => $data['place_id'],
                'place_url' => $data['place_url'],
                'attraction' => $data['attraction'],
                'is_active' => $data['is_active'],
                'start_date' => $data['start_date'] ?? date('Y-m-d'),
            ]);

            return $this->shopRepository->getWithRelations($shop->id, ['shopType', 'keywords']);
        });
    }

    public function update(Shop $shop, array $data): Shop
    {
        return DB::transaction(function () use ($shop, $data) {
            // Repository를 통해 Shop 업데이트
            $this->shopRepository->update($shop, [
                'name' => $data['name'] ?? $shop->name,
                'shop_type_id' => $data['shop_type_id'] ?? $shop->shop_type_id,
                'address' => $data['address'] ?? $shop->address,
                'phone_number' => $data['phone_number'] ?? $shop->phone_number,
                'place_id' => $data['place_id'] ?? $shop->place_id,
                'place_url' => $data['place_url'] ?? $shop->place_url,
                'attraction' => $data['attraction'] ?? $shop->attraction,
                'mission_active_status' => $data['mission_active_status'] ?? $shop->mission_active_status,
                'is_active' => $data['is_active'] ?? $shop->is_active,
            ]);

            return $this->shopRepository->getWithRelations($shop->id, ['shopType', 'keywords']);
        });
    }

    public function list(array $filters = []): Builder
    {
        // Repository를 통해 Shop 목록 조회
        return $this->shopRepository->getFilteredShops($filters);
    }

    public function detail(int $id): array
    {
        $shop = $this->shopRepository->findById($id);
        $shop->load('trafficKeywords', 'saveKeywords');

        $dailyMissionStatistic = $this->missionStatisticRepository->getDailyStatistic($shop->id);
        $dailyMissionStatisticList = $this->missionStatisticRepository->getDailyStatisticList($shop->id);
        $totalMissionStatistic = $this->missionStatisticRepository->getTotalStatistic($shop->id);

        $presentContract = $this->shopContractRepository->getPresentContract($shop->id);
        $contractList = $this->shopContractRepository->getContractList($shop->id);
        return [
            'shop' => ShopDetailResource::make($shop),
            'daily_mission_statistic' => $dailyMissionStatistic,
            'total_mission_statistic' => $totalMissionStatistic,
            'daily_mission_statistic_list' => $dailyMissionStatisticList,
            'present_contract' => isset($presentContract) ? ShopContractResource::make($presentContract) : null,
            'contracts' => ShopContractResource::collection($contractList),
        ];
    }

    public function changeMission(array $data, int $shopId): ?Shop
    {
        $shop = $this->shopRepository->findById($shopId);
        $this->shopRepository->update($shop, $data);
        return $shop;
    }

    /**
     * 키워드 제한을 검증합니다.
     *
     * @param array $keywords
     * @throws ValidationException
     */
    private function validateKeywordLimits(array $keywords): void
    {
        // 방문 키워드 개수 제한
        $visitKeywordsCount = collect($keywords)->filter(fn($keyword) => $keyword['is_visit_mission'] ?? false)->count();
        if ($visitKeywordsCount > self::MAX_VISIT_KEYWORDS) {
            throw ValidationException::withMessages([
                'keywords' => "방문 키워드는 최대 " . self::MAX_VISIT_KEYWORDS . "개까지 등록 가능합니다."
            ]);
        }

        // 저장 키워드 개수 제한
        $saveKeywordsCount = collect($keywords)->filter(fn($keyword) => !($keyword['is_visit_mission'] ?? true))->count();
        if ($saveKeywordsCount > self::MAX_SAVE_KEYWORDS) {
            throw ValidationException::withMessages([
                'keywords' => "저장 키워드는 최대 " . self::MAX_SAVE_KEYWORDS . "개까지 등록 가능합니다."
            ]);
        }
    }

    /**
     * 특정 가맹점의 일별 미션 통계를 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @param string|null $date 날짜 (Y-m-d 형식, null인 경우 오늘 날짜)
     * @return array 일별 미션 통계 데이터
     */
    public function getDailyMissionStatistic(int $shopId, ?string $date = null): array
    {
        return $this->missionStatisticRepository->getDailyStatistic($shopId, $date);
    }

    /**
     * 특정 가맹점의 일별 미션 통계 목록을 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @param string|null $startDate 시작 날짜 (Y-m-d 형식, null인 경우 30일 전)
     * @param string|null $endDate 종료 날짜 (Y-m-d 형식, null인 경우 오늘 날짜)
     * @return array 일별 미션 통계 데이터 목록
     */
    public function getDailyMissionStatisticList(int $shopId, ?string $startDate = null, ?string $endDate = null): array
    {
        return $this->missionStatisticRepository->getDailyStatisticList($shopId, $startDate, $endDate);
    }

    /**
     * 특정 가맹점의 전체 미션 통계를 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @return array 전체 미션 통계 데이터
     */
    public function getTotalMissionStatistic(int $shopId): array
    {
        return $this->missionStatisticRepository->getTotalStatistic($shopId);
    }

    /**
     * 특정 가맹점의 월별 미션 통계를 조회합니다.
     *
     * @param int $shopId 가맹점 ID
     * @param int|null $year 연도 (null인 경우 현재 연도)
     * @param int|null $month 월 (null인 경우 현재 월)
     * @return array 월별 미션 통계 데이터
     */
    public function getMonthlyMissionStatistic(int $shopId, ?int $year = null, ?int $month = null): array
    {
        return $this->missionStatisticRepository->getMonthlyStatistic($shopId, $year, $month);
    }
}
