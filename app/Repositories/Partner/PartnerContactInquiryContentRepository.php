<?php

declare(strict_types=1);

namespace App\Repositories\Partner;

use App\Models\PartnerContactInquiryContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PartnerContactInquiryContentRepository
{
    /**
     * 모든 문의 내용을 가져옵니다.
     */
    public function getAll(): Collection
    {
        return PartnerContactInquiryContent::all();
    }

    /**
     * 페이지네이션된 문의 내용을 가져옵니다.
     */
    public function getPaginated(int $perPage, int $page): LengthAwarePaginator
    {
        return PartnerContactInquiryContent::paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * ID로 문의 내용을 찾습니다.
     */
    public function findById(int $id): ?PartnerContactInquiryContent
    {
        return PartnerContactInquiryContent::find($id);
    }

    /**
     * 새 문의 내용을 생성합니다.
     */
    public function create(array $data): PartnerContactInquiryContent
    {
        return PartnerContactInquiryContent::create($data);
    }

    /**
     * 문의 내용을 업데이트합니다.
     */
    public function update(PartnerContactInquiryContent $inquiryContent, array $data): bool
    {
        return $inquiryContent->update($data);
    }

    /**
     * 문의 내용을 삭제합니다.
     */
    public function delete(PartnerContactInquiryContent $inquiryContent): bool
    {
        return $inquiryContent->delete();
    }
}
