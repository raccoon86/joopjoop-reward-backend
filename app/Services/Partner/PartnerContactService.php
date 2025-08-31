<?php

declare(strict_types=1);

namespace App\Services\Partner;

use App\Mail\PartnerContactNotification;
use App\Models\PartnerContact;
use App\Repositories\Partner\PartnerContactRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Mail;

class PartnerContactService
{
    /**
     * @var PartnerContactRepository
     */
    protected PartnerContactRepository $repository;

    /**
     * 생성자
     */
    public function __construct(PartnerContactRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * 모든 파트너 문의를 가져옵니다.
     */
    public function getAllPartnerContacts(): Collection
    {
        return $this->repository->getAll();
    }

    /**
     * 페이지네이션된 파트너 문의를 가져옵니다.
     */
    public function getPaginatedPartnerContacts(int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        return $this->repository->getPaginated($perPage, $page);
    }

    /**
     * ID로 파트너 문의를 찾습니다.
     */
    public function getPartnerContactById(int $id): ?PartnerContact
    {
        return $this->repository->findById($id);
    }

    /**
     * 새 파트너 문의를 생성합니다.
     */
    public function createPartnerContact(array $data): PartnerContact
    {
        $partnerContact = $this->repository->create($data);

        // 이메일 발송
        $this->sendNotificationEmail($partnerContact);

        return $partnerContact;
    }

    /**
     * 파트너 문의를 업데이트합니다.
     */
    public function updatePartnerContact(int $id, array $data): bool
    {
        $partnerContact = $this->repository->findById($id);

        if (!$partnerContact) {
            return false;
        }

        return $this->repository->update($partnerContact, $data);
    }

    /**
     * 파트너 문의를 삭제합니다.
     */
    public function deletePartnerContact(int $id): bool
    {
        $partnerContact = $this->repository->findById($id);

        if (!$partnerContact) {
            return false;
        }

        return $this->repository->delete($partnerContact);
    }

    public function getInquiryContents(): array
    {
        return $this->repository->getInquiryContents();
    }
    /**
     * 파트너 문의 알림 이메일을 발송합니다.
     */
    private function sendNotificationEmail(PartnerContact $partnerContact): void
    {
        Mail::to([
            'team.joopjoop@gmail.com',
            'delmont222@naver.com'
            ])
            ->send(new PartnerContactNotification($partnerContact));
    }
}
