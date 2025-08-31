<?php

declare(strict_types=1);

namespace App\Services\Shop;

use App\Models\ShopContract;
use App\Repositories\Shop\ShopContractRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShopContractService
{
    public function __construct(
        private readonly ShopContractRepository $shopContractRepository
    ) {}

    /**
     * 계약 목록을 조회합니다.
     *
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getContractList(array $filters = []): LengthAwarePaginator
    {
        return $this->shopContractRepository->getFilteredContracts($filters);
    }

    /**
     * 새로운 계약을 생성합니다.
     *
     * @param array $data
     * @return ShopContract
     */
    public function createContract(array $data): ShopContract
    {
        return DB::transaction(function () use ($data) {
            // 기존 활성 계약이 있는지 확인
            if (isset($data['status']) && $data['status'] === ShopContract::STATUS_ACTIVE) {
                $existingActiveContract = $this->shopContractRepository->getPresentContract($data['shop_id']);

                // 기존 활성 계약이 있으면 만료 처리
                if ($existingActiveContract) {
                    $this->shopContractRepository->update($existingActiveContract, [
                        'status' => ShopContract::STATUS_EXPIRED
                    ]);
                }
            }

            // 계약 날짜 검증
            $this->validateContractDates($data);

            // 새 계약 생성
            return $this->shopContractRepository->create($data);
        });
    }

    /**
     * 계약을 업데이트합니다.
     *
     * @param int $id
     * @param array $data
     * @return ShopContract
     */
    public function updateContract(int $id, array $data): ShopContract
    {
        return DB::transaction(function () use ($id, $data) {
            $contract = $this->shopContractRepository->findOrFail($id);

            // 기존 활성 계약이 있는지 확인 (상태가 변경되는 경우)
            if (isset($data['status']) && $data['status'] === ShopContract::STATUS_ACTIVE && $contract->status !== ShopContract::STATUS_ACTIVE) {
                $existingActiveContract = $this->shopContractRepository->getPresentContract($contract->shop_id);

                // 기존 활성 계약이 있고 현재 계약과 다른 경우 만료 처리
                if ($existingActiveContract && $existingActiveContract->id !== $contract->id) {
                    $this->shopContractRepository->update($existingActiveContract, [
                        'status' => ShopContract::STATUS_EXPIRED
                    ]);
                }
                $contract->shop->mission_active_status = 'active';
                $contract->shop->save();
            } else {
                if ($data['status'] === ShopContract::STATUS_EXPIRED) {
                    $contract->shop->mission_active_status = 'ready';
                } else if ($data['status'] === ShopContract::STATUS_SUSPENDED) {
                    $contract->shop->mission_active_status = 'paused';
                }
                $contract->shop->save();
            }

            // 계약 날짜 검증
            $this->validateContractDates(array_merge($contract->toArray(), $data));

            // 계약 업데이트
            $this->shopContractRepository->update($contract, $data);

            return $contract->refresh();
        });
    }

    /**
     * 계약을 삭제합니다.
     *
     * @param int $id
     * @return ShopContract
     */
    public function deleteContract(int $id): ShopContract
    {
        return DB::transaction(function () use ($id) {
            $contract = $this->shopContractRepository->findOrFail($id);
            $this->shopContractRepository->delete($contract);
            return $contract;
        });
    }

    /**
     * 계약 상세 정보를 조회합니다.
     *
     * @param int $id
     * @return ShopContract
     */
    public function getContractDetail(int $id): ShopContract
    {
        $contract = $this->shopContractRepository->getContractDetail($id);

        if (!$contract) {
            throw new \Exception('계약을 찾을 수 없습니다.');
        }

        return $contract;
    }

    /**
     * 가맹점의 현재 활성 계약을 조회합니다.
     *
     * @param int $shopId
     * @return ShopContract|null
     */
    public function getActiveContract(int $shopId): ?ShopContract
    {
        return $this->shopContractRepository->getPresentContract($shopId);
    }

    /**
     * 가맹점의 모든 계약 목록을 조회합니다.
     *
     * @param int $shopId
     * @return Collection
     */
    public function getShopContracts(int $shopId): Collection
    {
        return $this->shopContractRepository->getContractList($shopId);
    }

    /**
     * 종료된 계약의 상태를 업데이트합니다.
     *
     * @return int 업데이트된 계약 수
     */
    public function updateExpiredContracts(): int
    {
        $count = 0;

        return DB::transaction(function () use (&$count) {
            // 현재 날짜가 계약 종료일을 지났지만 상태가 'expired'가 아닌 계약들을 찾습니다.
            $expiredContracts = $this->shopContractRepository->getExpiredContracts();

            foreach ($expiredContracts as $contract) {
                $this->shopContractRepository->update($contract, [
                    'status' => ShopContract::STATUS_EXPIRED
                ]);

                $contract->shop->mission_active_status = 'completed';
                $contract->shop->save();
                $count++;
            }

            return $count;
        });
    }

    /**
     * 유효한 계약이 있지만 미션 상태가 active가 아닌 가맹점들을 active로 업데이트합니다.
     *
     * @return int 업데이트된 가맹점 수
     */
    public function activateMissionsWithValidContracts(): int
    {
        $count = 0;

        return DB::transaction(function () use (&$count) {
            // 유효한 계약이 있는 가맹점 ID 목록 가져오기
            $shopIdsWithActiveContracts = $this->shopContractRepository->getShopIdsWithActiveContracts();

            // 해당 가맹점 중 미션 상태가 active가 아닌 가맹점 찾기
            $shops = \App\Models\Shop::whereIn('id', $shopIdsWithActiveContracts)
                ->where('mission_active_status', '!=', 'active')
                ->get();

            foreach ($shops as $shop) {
                $shop->mission_active_status = 'active';
                $shop->save();
                $count++;
            }

            return $count;
        });
    }

    /**
     * 계약 날짜를 검증합니다.
     *
     * @param array $data
     * @throws ValidationException
     */
    private function validateContractDates(array $data): void
    {
        // 계약 시작일이 종료일보다 이후인지 확인
        if (isset($data['contract_start_date']) && isset($data['contract_end_date'])) {
            $startDate = new \DateTime($data['contract_start_date']);
            $endDate = new \DateTime($data['contract_end_date']);

            if ($startDate > $endDate) {
                throw ValidationException::withMessages([
                    'contract_end_date' => '계약 종료일은 시작일 이후여야 합니다.'
                ]);
            }
        }
    }
}
