<?php

namespace App\Repositories\Voucher;

use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Models\VoucherValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use function App\Repositories\auth;
use function App\Repositories\info;
use function App\Repositories\now;

class VoucherRepository
{
    public function create(array $data): Voucher
    {
        return Voucher::create($data);
    }

    public function update(int $id, array $data): Voucher
    {
        info("바우처 수정" , ['voucherId' => $id, 'datas' => $data]);
        $voucher = Voucher::findOrFail($id);
        $voucher->update($data);

        return $voucher;
    }

    public function delete(int $id): void
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->delete();
    }

    public function findAll(): Builder
    {
        return Voucher::query();
    }

    public function findAllActive(): Builder
    {
        return Voucher::query()->where('is_active', true);
    }

    public function findById(int $id): Voucher
    {
        return Voucher::findOrFail($id);
    }

    public function findActiveVouchers(int $limit = 10): Collection
    {
        return Voucher::where('is_active', true)->limit($limit)->get();
    }

    public function checkVoucher(int $voucherId): bool
    {
        return Voucher::where('id', $voucherId)->where('is_active', true)->exists();
    }

    public function findAllUserVouchers(): Collection
    {
        return UserVoucher::where('user_id', auth()->user()->id)->get();
    }

    public function findVoucherValues(int $voucherId): Collection
    {
        return VoucherValue::where('voucher_id', $voucherId)->select('id', 'voucher_id', 'value', 'voucher_code', 'limit_day')->get();
    }

    public function createUserVoucher(int $userId, int $voucherId, int $value, string $status, string $voucherCode, string $orderNumber, string $couponImages): UserVoucher
    {
        return UserVoucher::create([
            'user_id' => $userId,
            'voucher_id' => $voucherId,
            'voucher_code' => $voucherCode,
            'order_number' => $orderNumber,
            'value' => $value,
            'status' => $status,
            'coupon_images' => $couponImages,
            'purchased_date' => now(),
        ]);
    }

    public function getUserVouchers(int $perPage = 10, int $page = 1): Collection|LengthAwarePaginator
    {
        return UserVoucher::where('user_id', auth()->user()->id)
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function getUserVoucher(int $id): UserVoucher
    {
        return UserVoucher::where('user_id', auth()->user()->id)->where('id', $id)->first();
    }

    public function orderNumberExists(string $orderNumber): bool
    {
        return UserVoucher::where('order_number', $orderNumber)->exists();
    }

}
