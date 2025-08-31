<?php

declare(strict_types=1);

namespace App\Repositories\Partner;

use App\Models\PartnerContact;
use App\Models\PartnerContactInquiryContent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PartnerContactRepository
{
    /**
     * 모든 파트너 문의를 가져옵니다.
     */
    public function getAll(): Collection
    {
        return PartnerContact::with('inquiryContent')->get();
    }

    /**
     * 페이지네이션된 파트너 문의를 가져옵니다.
     */
    public function getPaginated(int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return PartnerContact::paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * ID로 파트너 문의를 찾습니다.
     */
    public function findById(int $id): ?PartnerContact
    {
        return PartnerContact::with('inquiryContent')->find($id);
    }

    /**
     * 새 파트너 문의를 생성합니다.
     */
    public function create(array $data): PartnerContact
    {
        return PartnerContact::create($data);
    }

    /**
     * 파트너 문의를 업데이트합니다.
     */
    public function update(PartnerContact $partnerContact, array $data): bool
    {
        return $partnerContact->update($data);
    }

    /**
     * 파트너 문의를 삭제합니다.
     */
    public function delete(PartnerContact $partnerContact): bool
    {
        return $partnerContact->delete();
    }

    public function getInquiryContents(): array
    {
        return PartnerContactInquiryContent::pluck('inquiry_content')->toArray();
    }
}
