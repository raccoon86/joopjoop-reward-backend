<?php

declare(strict_types=1);

namespace App\Services\Voucher;

use App\Models\VoucherValue;
use App\Repositories\Voucher\VoucherValueRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherValueService
{
    public function __construct(
        private readonly VoucherValueRepository $voucherValueRepository
    ) {}

    /**
     * 바우처 값 목록을 조회합니다.
     *
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getVoucherValueList(array $filters = []): LengthAwarePaginator
    {
        return $this->voucherValueRepository->getFilteredVoucherValues($filters);
    }

    /**
     * 모든 바우처 값을 조회합니다.
     *
     * @return Collection
     */
    public function getAllVoucherValues(): Collection
    {
        return $this->voucherValueRepository->getAllVoucherValues();
    }

    /**
     * 새로운 바우처 값을 생성합니다.
     *
     * @param array $data
     * @return VoucherValue
     */
    public function createVoucherValue(array $data): VoucherValue
    {
        return DB::transaction(function () use ($data) {
            // 새 바우처 값 생성
            return $this->voucherValueRepository->create($data);
        });
    }

    /**
     * 바우처 값을 업데이트합니다.
     *
     * @param int $id
     * @param array $data
     * @return VoucherValue
     */
    public function updateVoucherValue(int $id, array $data): VoucherValue
    {
        return DB::transaction(function () use ($id, $data) {
            $voucherValue = $this->voucherValueRepository->findOrFail($id);

            // 바우처 값 업데이트
            $this->voucherValueRepository->update($voucherValue, $data);

            return $voucherValue->refresh();
        });
    }

    /**
     * 바우처 값을 삭제합니다.
     *
     * @param int $id
     * @return VoucherValue
     */
    public function deleteVoucherValue(int $id): VoucherValue
    {
        return DB::transaction(function () use ($id) {
            $voucherValue = $this->voucherValueRepository->findOrFail($id);

            // 바우처 값이 사용 중인지 확인하는 로직이 필요하다면 여기에 추가

            $this->voucherValueRepository->delete($voucherValue);
            return $voucherValue;
        });
    }

    /**
     * 바우처 값 상세 정보를 조회합니다.
     *
     * @param int $id
     * @return VoucherValue
     */
    public function getVoucherValueDetail(int $id): VoucherValue
    {
        $voucherValue = $this->voucherValueRepository->findById($id);

        if (!$voucherValue) {
            throw new \Exception('바우처 값을 찾을 수 없습니다.');
        }

        return $voucherValue;
    }
}
