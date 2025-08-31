<?php

namespace App\Services\Partner;

use App\Models\PartnerInquiry;
use App\Repositories\Partner\PartnerInquiryRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PartnerInquiryService
{
    protected PartnerInquiryRepository $inquiryRepository;

    public function __construct(PartnerInquiryRepository $inquiryRepository)
    {
        $this->inquiryRepository = $inquiryRepository;
    }

    /**
     * 문의사항 목록 조회
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getList(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->inquiryRepository->getList($filters, $perPage);
    }

    /**
     * 문의사항 상세 조회
     *
     * @param int $id
     * @return PartnerInquiry|null
     */
    public function find(int $id): ?PartnerInquiry
    {
        return $this->inquiryRepository->find($id);
    }

    /**
     * 문의사항 등록
     *
     * @param array $data
     * @return PartnerInquiry
     */
    public function create(array $data): PartnerInquiry
    {
        DB::beginTransaction();
        try {
            $inquiry = $this->inquiryRepository->create($data);

            if (!empty($data['attachments'])) {
                foreach ($data['attachments'] as $file) {
                    $path = Storage::disk('public')->put('inquiries', $file);
                    $inquiry->attachments()->create([
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType()
                    ]);
                }
            }

            DB::commit();
            return $inquiry->fresh(['attachments']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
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
        DB::beginTransaction();
        try {
            $inquiry = $this->inquiryRepository->update($id, $data);

            if (!empty($data['attachments'])) {
                foreach ($data['attachments'] as $file) {
                    $path = Storage::disk('public')->put('inquiries', $file);
                    $inquiry->attachments()->create([
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType()
                    ]);
                }
            }

            DB::commit();
            return $inquiry->fresh(['attachments']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * 문의사항 삭제
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        DB::beginTransaction();
        try {
            $inquiry = $this->inquiryRepository->find($id);

            // 첨부파일 삭제
            foreach ($inquiry->attachments as $attachment) {
                Storage::disk('public')->delete($attachment->file_path);
            }

            $result = $this->inquiryRepository->delete($id);

            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
