<?php

declare(strict_types=1);

namespace App\Services\Shop;

use App\Models\Keyword;
use App\Repositories\Shop\ShopKeywordRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use function App\Services\info;

class ShopKeywordService
{
    /**
     * @var ShopKeywordRepository
     */
    protected ShopKeywordRepository $repository;

    /**
     * 생성자
     */
    public function __construct(ShopKeywordRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * 새로운 키워드를 생성합니다.
     */
    public function createKeyword(array $data): bool
    {
        $keywords = explode(',', $data['keywords']);

        foreach ($keywords as $keyword) {
            $data['name'] = trim($keyword);
            DB::transaction(function () use ($data) {
                try {
                    $this->repository->create($data);
                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    throw $e;
                }
            });
        }

        return true;
    }

    /**
     * 키워드를 업데이트합니다.
     */
    public function updateKeyword(int $id, array $data): ?Keyword
    {
        return DB::transaction(function () use ($id, $data) {
            $keyword = $this->repository->findById($id);

            if (!$keyword) {
                return null;
            }

            $this->repository->update($keyword, $data);
            return $keyword->refresh();
        });
    }

    /**
     * 키워드를 삭제합니다.
     */
    public function deleteKeyword(int $id): ?Keyword
    {
        return DB::transaction(function () use ($id) {
            $keyword = $this->repository->findById($id);

            if (!$keyword) {
                return null;
            }

            $this->repository->delete($keyword);
            return $keyword;
        });
    }

    /**
     * 키워드 상태를 변경합니다.
     */
    public function changeKeywordStatus(int $id, array $data): ?Keyword
    {
        return DB::transaction(function () use ($id, $data) {
            $keyword = $this->repository->findById($id);
            $shop = $keyword->shop;

            if ($data['is_visit_mission'] == false) {
                $data['is_phone'] = false;
                $data['is_address'] = false;
                $data['is_attraction'] = false;
            }

            if ($data['is_active'] == true) {
                $data['is_report'] = 0;
                $data['report_count'] = 0;
            }

            if (!$keyword) {
                return null;
            }
            info('키워드 상태 변경', ['keyword' => $keyword, 'data' => $data]);

            $this->repository->update($keyword, $data);

            $existsKeyword = $this->repository->existsActiveKeywordByShopId($shop->id);

            if ($existsKeyword) {
                $shop->mission_active_status = 'active';
            } else {
                $shop->mission_active_status = 'ready';
            }
            $shop->save();

            return $keyword->refresh();
        });
    }

    /**
     * 가맹점 ID로 키워드를 조회합니다.
     */
    public function getKeywordsByShopId(int $shopId): Collection
    {
        return $this->repository->getByShopId($shopId);
    }
}
