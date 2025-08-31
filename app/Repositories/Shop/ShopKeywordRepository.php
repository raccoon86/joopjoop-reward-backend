<?php

declare(strict_types=1);

namespace App\Repositories\Shop;

use App\Models\Keyword;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use function App\Repositories\collect;
use function App\Repositories\info;

class ShopKeywordRepository
{
    public function __construct(private readonly Keyword $keyword) {}

    public function existsActiveKeyword(int $shopId): bool
    {
        return $this->keyword->where('shop_id', $shopId)->where('is_active', true)->exists();
    }

    /**
     * 상점에 키워드를 생성합니다.
     *
     * @param Shop $shop
     * @param array $keywords
     * @return Collection
     */
    public function createKeywords(Shop $shop, array $keywords): Collection
    {
        $createdKeywords = collect();

        collect($keywords)->each(function ($keyword) use ($shop, &$createdKeywords) {
            $createdKeyword = $shop->keywords()->create([
                'keyword' => $keyword['keyword'],
                'is_visit' => $keyword['is_visit'],
                'is_available' => $keyword['is_available'],
            ]);

            $createdKeywords->push($createdKeyword);
        });

        return $createdKeywords;
    }

    /**
     * 상점의 키워드를 동기화합니다.
     *
     * @param Shop $shop
     * @param array $keywords
     * @return void
     */
    public function syncKeywords(Shop $shop, array $keywords): void
    {
        // 기존 키워드 삭제
        $shop->keywords()->whereNotIn('id', collect($keywords)->pluck('id')->filter())->delete();

        // 키워드 생성 또는 업데이트
        collect($keywords)->each(function ($keyword) use ($shop) {
            if (isset($keyword['id'])) {
                $shop->keywords()->where('id', $keyword['id'])->update([
                    'keyword' => $keyword['keyword'],
                    'is_visit' => $keyword['is_visit'],
                    'is_available' => $keyword['is_available'],
                ]);
            } else {
                $shop->keywords()->create([
                    'keyword' => $keyword['keyword'],
                    'is_visit' => $keyword['is_visit'],
                    'is_available' => $keyword['is_available'],
                ]);
            }
        });
    }

    /**
     * 상점의 모든 키워드를 조회합니다.
     *
     * @param int $shopId
     * @return Collection
     */
    public function getKeywordsByShopId(int $shopId): Collection
    {
        return Keyword::where('shop_id', $shopId)->get();
    }

    public function getVisitKeywordsByShopIdWithActive(int $shopId, string $missionType): array
    {
        $startTime = microtime(true);

        $query = Keyword::where('shop_id', $shopId)
            ->where('is_active', true);

        switch ($missionType) {
            case 'phone':
                $query->where('is_phone', true);
                break;
            case 'attractions':
                $query->where('is_attraction', true);
                break;
            case 'address':
                $query->where('is_address', true);
                break;
            default:
                $query->where('is_visit_mission', true);
                break;
        }

        $keywords = $query->get()
            ->pluck('name')
            ->toArray();

        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        \Log::info('getVisitKeywordsByShopIdWithActive 성능 로그', [
            'shop_id' => $shopId,
            'mission_type' => $missionType,
            'execution_time_ms' => $executionTime,
            'keywords_count' => count($keywords)
        ]);

        return $keywords;
    }

    public function getVisitKeywordIdByKeyword(string $keyword): int
    {
        $startTime = microtime(true);

        $keywordObj = Keyword::where('name', $keyword)->first();

        $executionTime = round((microtime(true) - $startTime) * 1000, 2);
        \Log::info('getVisitKeywordIdByKeyword 성능 로그', [
            'keyword' => $keyword,
            'execution_time_ms' => $executionTime
        ]);

        return $keywordObj->id;
    }

    /**
     * 새로운 키워드를 생성합니다.
     *
     * @param array $data
     * @return Keyword
     */
    public function create(array $data): Keyword
    {
        return $this->keyword->create($data);
    }

    /**
     * ID로 키워드를 조회합니다.
     *
     * @param int $id
     * @return Keyword|null
     */
    public function findById(int $id): ?Keyword
    {
        return $this->keyword->find($id);
    }

    /**
     * ID로 키워드를 조회하거나 예외를 발생시킵니다.
     *
     * @param int $id
     * @return Keyword
     */
    public function findOrFail(int $id): Keyword
    {
        return $this->keyword->findOrFail($id);
    }

    /**
     * 키워드 정보를 업데이트합니다.
     *
     * @param Keyword $keyword
     * @param array $data
     * @return bool
     */
    public function update(Keyword $keyword, array $data): bool
    {
        return $keyword->update($data);
    }

    /**
     * 키워드를 삭제합니다.
     *
     * @param Keyword $keyword
     * @return bool|null
     */
    public function delete(Keyword $keyword): ?bool
    {
        return $keyword->delete();
    }

    /**
     * 가맹점 ID로 키워드를 조회합니다.
     *
     * @param int $shopId
     * @return Collection
     */
    public function getByShopId(int $shopId): Collection
    {
        return $this->keyword->where('shop_id', $shopId)->get();
    }

    public function existsActiveKeywordByShopId(int $shopId): bool
    {
        return $this->keyword->where('shop_id', $shopId)->where('is_active', true)->exists();
    }

    /**
     * 상점의 모든 키워드를 삭제합니다.
     *
     * @param int $shopId
     * @return int
     */
    public function deleteKeywordsByShopId(int $shopId): bool
    {
        return Keyword::where('shop_id', $shopId)->delete();
    }

    /**
     * 가맹점의 키워드 중 특정 미션 타입에만 허용되는 키워드를 가져와서 미션 타입 배열을 만듭니다.
     *
     * @param int $shopId
     * @return array
     */
    public function getAllowedMissionTypesByShopId(int $shopId, string $missionTypeName): array
    {
        $startTime = microtime(true);

        $keywords = $this->keyword->where('shop_id', $shopId)
            ->where('is_active', true)
            ->where('is_visit_mission', true)
            ->get();

        $dbQueryTime = round((microtime(true) - $startTime) * 1000, 2);

        $allowedMissionTypes = [];

        foreach ($keywords as $keyword) {
            info($keyword);
            // 현재 미션 타입을 제외하고 허용된 미션 타입 추가
            if ($keyword->is_phone && $missionTypeName !== 'phone') {
                $allowedMissionTypes[] = 'phone';
            }

            if ($keyword->is_address && $missionTypeName !== 'address') {
                $allowedMissionTypes[] = 'address';
            }

            if ($keyword->is_attraction && $missionTypeName !== 'attractions') {
                $allowedMissionTypes[] = 'attractions';
            }
        }

        // 중복 제거
        $result = array_unique($allowedMissionTypes);

        $totalTime = round((microtime(true) - $startTime) * 1000, 2);
        \Log::info('getAllowedMissionTypesByShopId 성능 로그', [
            'shop_id' => $shopId,
            'mission_type' => $missionTypeName,
            'db_query_time_ms' => $dbQueryTime,
            'total_execution_time_ms' => $totalTime,
            'keywords_count' => count($keywords),
            'allowed_types_count' => count($result)
        ]);

        return $result;
    }
}
