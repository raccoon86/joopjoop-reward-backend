<?php

declare(strict_types=1);

namespace App\Repositories\Shop;

use App\Models\ShopContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use function App\Repositories\now;

class ShopContractRepository
{
    public function __construct(private readonly ShopContract $shopContract) {}

    /**
     * 현재 유효한 계약을 조회합니다.
     *
     * @param int $shopId
     * @return ShopContract|null
     */
    public function getPresentContract(int $shopId): ?ShopContract
    {
        return ShopContract::where('shop_id', $shopId)
            ->orderBy('contract_start_date', 'desc')
            ->first();
    }

    /**
     * 가맹점의 계약 정보를 조회합니다.
     *
     * @param int $shopId
     * @return ShopContract|null
     */
    public function getContractByShopId(int $shopId): ?ShopContract
    {
        return ShopContract::where('shop_id', $shopId)
            ->where('status', ShopContract::STATUS_ACTIVE)
            ->orderBy('contract_start_date', 'desc')
            ->first();
    }
    /**
     * 가맹점의 모든 계약 목록을 조회합니다.
     *
     * @param int $shopId
     * @return Collection
     */
    public function getContractList(int $shopId): Collection
    {
        return ShopContract::where('shop_id', $shopId)
            ->orderBy('contract_start_date', 'desc')
            ->get();
    }

    public function getExpiredContracts(): Collection
    {
        return $this->shopContract->where('contract_end_date', '<', now())
            ->where('status', '!=', ShopContract::STATUS_EXPIRED)
            ->get();
    }

    /**
     * 계약 목록을 필터링하여 조회합니다.
     *
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getFilteredContracts(array $filters = []): LengthAwarePaginator
    {
        $query = $this->shopContract->newQuery()->with('shop');

        // 가맹점 ID로 필터링
        if (isset($filters['shop_id']) && $filters['shop_id']) {
            $query->where('shop_id', $filters['shop_id']);
        }

        // 가맹점 이름으로 검색
        if (isset($filters['shop_name']) && $filters['shop_name']) {
            $query->whereHas('shop', function (Builder $query) use ($filters) {
                $query->where('name', 'like', '%' . $filters['shop_name'] . '%');
            });
        }

        // 계약 상태로 필터링
        if (isset($filters['status']) && $filters['status']) {
            $query->where('status', $filters['status']);
        }

        // 계약 시작일 범위로 필터링
        if (isset($filters['start_date']) && $filters['start_date']) {
            $query->where('contract_start_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date']) && $filters['end_date']) {
            $query->where('contract_end_date', '<=', $filters['end_date']);
        }

        // 계약 시작일 순으로 정렬
        $query->orderBy('contract_start_date', $filters['sort_direction'] ?? 'asc');

        return $query->paginate($filters['per_page'] ?? 15, ['*'], 'page', $filters['page'] ?? 1);
    }

    /**
     * 새로운 계약을 생성합니다.
     *
     * @param array $data
     * @return ShopContract
     */
    public function create(array $data): ShopContract
    {
        return $this->shopContract->create($data);
    }

    /**
     * ID로 계약을 조회합니다.
     *
     * @param int $id
     * @return ShopContract|null
     */
    public function findById(int $id): ?ShopContract
    {
        return $this->shopContract->find($id);
    }

    /**
     * ID로 계약을 조회하거나 예외를 발생시킵니다.
     *
     * @param int $id
     * @return ShopContract
     */
    public function findOrFail(int $id): ShopContract
    {
        return $this->shopContract->findOrFail($id);
    }

    /**
     * 계약 정보를 업데이트합니다.
     *
     * @param ShopContract $contract
     * @param array $data
     * @return bool
     */
    public function update(ShopContract $contract, array $data): bool
    {
        return $contract->update($data);
    }

    /**
     * 계약을 삭제합니다.
     *
     * @param ShopContract $contract
     * @return bool|null
     */
    public function delete(ShopContract $contract): ?bool
    {
        return $contract->delete();
    }

    /**
     * 계약 상세 정보를 조회합니다.
     *
     * @param int $id
     * @return ShopContract|null
     */
    public function getContractDetail(int $id): ?ShopContract
    {
        return $this->shopContract->with('shop')->find($id);
    }

    /**
     * 현재 활성화된 가맹점 수를 반환합니다.
     *
     * @return int
     */
    public function getAvailableShopsCount(): int
    {
        return $this->shopContract->where('status', operator: ShopContract::STATUS_ACTIVE)->count();
    }

    /**
     * 현재 활성화된 계약이 있는 가맹점 ID 목록을 반환합니다.
     *
     * @return array
     */
    public function getShopIdsWithActiveContracts(): array
    {
        return $this->shopContract
            ->where('status', ShopContract::STATUS_ACTIVE)
            ->where('contract_start_date', '<=', now())
            ->where('contract_end_date', '>=', now())
            ->pluck('shop_id')
            ->toArray();
    }
}
