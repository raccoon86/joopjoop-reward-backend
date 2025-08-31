<?php

namespace App\Services\Voucher;

use App\Models\UserVoucher;
use App\Repositories\Voucher\VoucherRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use function App\Services\info;

class UserVoucherService
{
    private VoucherRepository $voucherRepository;
    private VoucherService $voucherService;
    public function __construct(VoucherRepository $voucherRepository, VoucherService $voucherService)
    {
        $this->voucherRepository = $voucherRepository;
        $this->voucherService = $voucherService;
    }

    public function getUserVouchers(int $perPage = 10, int $page = 1): Collection|LengthAwarePaginator
    {
        return $this->voucherRepository->getUserVouchers($perPage, $page);
    }

    public function getUserVoucher(int $id): UserVoucher
    {
        return $this->voucherRepository->getUserVoucher($id);
    }

    public function getUserVouchersWithVoucher(): void
    {
        $vouchers = $this->voucherRepository->findAllUserVouchers();
        $vouchers->each(function ($voucher) {

            $result = $this->voucherService->checkVoucherWithApi($voucher->order_number);
            info("바우처 상태 체크", ['result' => $result]);
            if ($result['status'] === 'success') {
                $voucherStatus = $result['result']['pinStatusNm'];
                if($voucherStatus == '02') {
                    $voucher->status = 'used';
                } else if ($voucherStatus == '03') {
                    $voucher->status = 'returned';
                } else if ($voucherStatus == '08' || $voucherStatus == '11') {
                    $voucher->status = 'expired';
                } else if ($voucherStatus == '07') {
                    $voucher->status = 'canceled';
                }
                $voucher->save();
            }
        });
    }
}
