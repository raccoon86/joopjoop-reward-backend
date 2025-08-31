<?php

declare(strict_types=1);

namespace App\Repositories\Shop;

use App\Models\Shop;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ShopRepository
{
    public function __construct(private readonly Shop $shop) {}

    public function paginateShops(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->shop->withCount(['placeMissionKeywords', 'visitMissionKeywords'])
            ->when(isset($filters['name']), fn($query) => $query->where('name', 'like', "%{$filters['name']}%"))
            ->paginate($perPage);
    }

    public function findShopWithKeywords(int $id): ?Shop
    {
        return $this->shop->with(['placeMissionKeywords', 'visitMissionKeywords'])->find($id);
    }

    public function bulkUpdateActiveStatus(array $ids, bool $isActive): void
    {
        $this->shop->whereIn('id', $ids)->update(['is_active' => $isActive]);
    }

    public function bulkUpdateVisitMissionStatus(array $ids, bool $useVisitMission): void
    {
        $this->shop->whereIn('id', $ids)->update(['use_visit_mission' => $useVisitMission]);
    }

    public function getCompletedAndPausedShopIds(): array
    {
        return $this->shop
        ->where('mission_active_status', 'completed')
        ->orWhere('mission_active_status', 'paused')
        ->pluck('id')->toArray();
    }

    public function getShopWhereNotInCompletedShopIds(array $completedMissionShopIds, array $completedMissionShopIdsByIp, array $recentCompletedMissionShopIds, array $recentReportMissionShopIds): ?Shop
    {
        $whereNotInShopIds = array_merge($completedMissionShopIds, $completedMissionShopIdsByIp, $recentCompletedMissionShopIds, $recentReportMissionShopIds);
        $shop =  $this->shop->where('mission_active_status', 'active')->whereNotIn('id', $whereNotInShopIds)->inRandomOrder()->first();
        if (!$shop) {
            $whereNotInShopIds = array_merge($completedMissionShopIds, $completedMissionShopIdsByIp, $recentReportMissionShopIds);
            return $this->shop->where('mission_active_status', 'active')->whereNotIn('id', $whereNotInShopIds)->inRandomOrder()->first();
        }
        return $shop;
    }

    public function getExistMissionShopIds(array $completedMissionShopIds): bool
    {
        return $this->shop->whereNotIn('id', $completedMissionShopIds)->exists();
    }
    /**
     * 새로운 상점을 생성합니다.
     *
     * @param array $data
     * @return Shop
     */
    public function create(array $data): Shop
    {
        return Shop::create($data);
    }

    /**
     * 상점 정보를 업데이트합니다.
     *
     * @param Shop $shop
     * @param array $data
     * @return bool
     */
    public function update(Shop $shop, array $data): bool
    {
        return $shop->update($data);
    }

    /**
     * ID로 상점을 조회합니다.
     *
     * @param int $id
     * @return Shop|null
     */
    public function findById(int $id): ?Shop
    {
        return Shop::find($id);
    }

    /**
     * 관계를 포함하여 상점을 조회합니다.
     *
     * @param int $id
     * @param array $relations
     * @return Shop|null
     */
    public function getWithRelations(int $id, array $relations = []): ?Shop
    {
        return Shop::with($relations)->find($id);
    }

    /**
     * 필터링된 상점 목록을 조회합니다.
     *
     * @param array $filters
     * @return Builder
     */
    public function getFilteredShops(array $filters = []): Builder
    {
        $query = Shop::query();

        \Log::debug('ShopRepository::getFilteredShops 필터 적용 시작', ['filters' => $filters]);

        if (isset($filters['search'])) {
            \Log::debug('검색어 필터 적용', ['search' => $filters['search']]);
            $query->where(function($query) use ($filters) {
                $query->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('address', 'like', "%{$filters['search']}%")
                  ->orWhere('phone_number', 'like', "%{$filters['search']}%");
            });
        }

        if (isset($filters['is_active'])) {
            \Log::debug('활성화 상태 필터 적용', ['is_active' => $filters['is_active']]);
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['shop_type_id'])) {
            \Log::debug('가맹점 타입 필터 적용', ['shop_type_id' => (int)$filters['shop_type_id']]);
            $query->where('shop_type_id', (int)$filters['shop_type_id']);
        }

        if (isset($filters['mission_active_status'])) {
            \Log::debug('미션 활성화 상태 필터 적용', ['mission_active_status' => $filters['mission_active_status']]);
            $query->where('mission_active_status', $filters['mission_active_status']);
        }

        if (isset($filters['start_date'])) {
            \Log::debug('시작일 필터 적용', ['start_date' => $filters['start_date']]);
            $query->where('start_date', $filters['start_date']);
        }

        \Log::debug('ShopRepository::getFilteredShops 필터 적용 완료');

        $query->with(['keywords' => function ($query) {
            $query->selectRaw('shop_id,
                SUM(CASE WHEN is_visit_mission = true THEN 1 ELSE 0 END) as total_visit_count,
                SUM(CASE WHEN is_visit_mission = false THEN 1 ELSE 0 END) as total_save_count,
                SUM(CASE WHEN is_visit_mission = true AND is_active = true THEN 1 ELSE 0 END) as available_visit_count,
                SUM(CASE WHEN is_visit_mission = false AND is_active = true THEN 1 ELSE 0 END) as available_save_count'
            )
            ->groupBy('shop_id');
        }]);

        return $query;
    }

    /**
     * 모든 상점을 조회합니다.
     *
     * @return Collection
     */
    public function getAll(): Collection
    {
        return Shop::all();
    }


    public function getAllByActiveStatus(): Collection
    {
        return Shop::where('is_active', true)->get();
    }
    /**
     * 상점을 삭제합니다.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $shop = $this->findById($id);

        if (!$shop) {
            return false;
        }

        return $shop->delete();
    }
}
