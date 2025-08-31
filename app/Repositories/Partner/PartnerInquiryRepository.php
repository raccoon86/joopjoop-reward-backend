<?php

namespace App\Repositories\Partner;

use App\Repositories\PartnerInquiry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PartnerInquiryRepository
{
    /**
     * 문의사항 목록 조회
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getList(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = PartnerInquiry::query()
            ->with(['partner', 'category'])
            ->latest();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('title', 'like', "%{$filters['search']}%")
                    ->orWhere('content', 'like', "%{$filters['search']}%");
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * 문의사항 상세 조회
     *
     * @param int $id
     * @return PartnerInquiry|null
     */
    public function find(int $id): ?PartnerInquiry
    {
        return PartnerInquiry::with(['partner', 'category', 'attachments'])->find($id);
    }

    /**
     * 문의사항 등록
     *
     * @param array $data
     * @return PartnerInquiry
     */
    public function create(array $data): PartnerInquiry
    {
        return PartnerInquiry::create($data);
    }

    /**
     * 문의사항 수정
     *
     * @param int $id
     * @param array $data
     * @return PartnerInquiry
     */
    public function update(int $id, array $data): PartnerInquiry
    {
        $inquiry = PartnerInquiry::findOrFail($id);
        $inquiry->update($data);
        return $inquiry->fresh();
    }

    /**
     * 문의사항 삭제
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return PartnerInquiry::findOrFail($id)->delete();
    }
}
