<?php

declare(strict_types=1);

namespace App\Services\Partner;

use App\Models\PartnerContactInquiryContent;
use App\Repositories\Partner\PartnerContactInquiryContentRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PartnerContactInquiryContentService
{
    /**
     * @var PartnerContactInquiryContentRepository
     */
    protected PartnerContactInquiryContentRepository $repository;

    /**
     * 생성자
     */
    public function __construct(PartnerContactInquiryContentRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * 모든 문의 내용을 가져옵니다.
     */
    public function getAllInquiryContents(): Collection
    {
        return $this->repository->getAll();
    }

    /**
     * 페이지네이션된 문의 내용을 가져옵니다.
     */
    public function getPaginatedInquiryContents(int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->repository->getPaginated($perPage, $page);
    }

    /**
     * ID로 문의 내용을 찾습니다.
     */
    public function getInquiryContentById(int $id): ?PartnerContactInquiryContent
    {
        return $this->repository->findById($id);
    }

    /**
     * 새 문의 내용을 생성합니다.
     */
    public function createInquiryContent(array $data): PartnerContactInquiryContent
    {
        return $this->repository->create($data);
    }

    /**
     * 문의 내용을 업데이트합니다.
     */
    public function updateInquiryContent(int $id, array $data): bool
    {
        $inquiryContent = $this->repository->findById($id);

        if (!$inquiryContent) {
            return false;
        }

        return $this->repository->update($inquiryContent, $data);
    }

    /**
     * 문의 내용을 삭제합니다.
     */
    public function deleteInquiryContent(int $id): bool
    {
        $inquiryContent = $this->repository->findById($id);

        if (!$inquiryContent) {
            return false;
        }

        return $this->repository->delete($inquiryContent);
    }
}
