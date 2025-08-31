<?php

declare(strict_types=1);

namespace App\Repositories\Voucher;

use App\Models\VoucherValue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class VoucherValueRepository
{
    public function __construct(private readonly VoucherValue $voucherValue) {}

    /**
     * 바우처 값 목록을 조회합니다.
     *
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getFilteredVoucherValues(array $filters = []): LengthAwarePaginator
    {
        $query = $this->voucherValue->newQuery();

        // 값으로 필터링
        if (isset($filters['value']) && $filters['value']) {
            $query->where('value', 'like', '%' . $filters['value'] . '%');
        }

        // 정렬
        $sortField = $filters['sort_field'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        return $query->paginate($filters['per_page'] ?? 15, ['*'], 'page', $filters['page'] ?? 1);
    }

    /**
     * 모든 바우처 값을 조회합니다.
     *
     * @return Collection
     */
    public function getAllVoucherValues(): Collection
    {
        return $this->voucherValue->all();
    }

    /**
     * 새로운 바우처 값을 생성합니다.
     *
     * @param array $data
     * @return VoucherValue
     */
    public function create(array $data): VoucherValue
    {
        return $this->voucherValue->create($data);
    }

    /**
     * ID로 바우처 값을 조회합니다.
     *
     * @param int $id
     * @return VoucherValue|null
     */
    public function findById(int $id): ?VoucherValue
    {
        return $this->voucherValue->find($id);
    }

    /**
     * ID로 바우처 값을 조회하거나 예외를 발생시킵니다.
     *
     * @param int $id
     * @return VoucherValue
     */
    public function findOrFail(int $id): VoucherValue
    {
        return $this->voucherValue->findOrFail($id);
    }

    /**
     * 바우처 값을 업데이트합니다.
     *
     * @param VoucherValue $voucherValue
     * @param array $data
     * @return bool
     */
    public function update(VoucherValue $voucherValue, array $data): bool
    {
        return $voucherValue->update($data);
    }

    /**
     * 바우처 값을 삭제합니다.
     *
     * @param VoucherValue $voucherValue
     * @return bool|null
     */
    public function delete(VoucherValue $voucherValue): ?bool
    {
        return $voucherValue->delete();
    }
}
