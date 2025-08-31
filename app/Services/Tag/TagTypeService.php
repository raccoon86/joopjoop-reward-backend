<?php

declare(strict_types=1);

namespace App\Services\Tag;

use App\Models\TagType;
use App\Repositories\Tag\TagTypeRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TagTypeService
{
    /**
     * TagType 리포지토리 인스턴스
     */
    protected TagTypeRepository $tagTypeRepository;

    /**
     * 생성자
     */
    public function __construct(TagTypeRepository $tagTypeRepository)
    {
        $this->tagTypeRepository = $tagTypeRepository;
    }

    /**
     * 태그 타입 목록을 페이지네이션하여 가져옵니다.
     *
     * @param int $perPage 페이지당 항목 수
     * @param string|null $search 검색어
     * @return LengthAwarePaginator
     */
    public function getPaginated(int $perPage = 10, int $page = 1, ?string $search = null): LengthAwarePaginator
    {
        return $this->tagTypeRepository->getPaginated($perPage, $page, $search);
    }

    /**
     * ID로 태그 타입을 찾습니다.
     *
     * @param int $id 태그 타입 ID
     * @return TagType|null
     */
    public function findById(int $id): ?TagType
    {
        return $this->tagTypeRepository->findById($id);
    }

    /**
     * 새 태그 타입을 생성합니다.
     *
     * @param array $data 태그 타입 데이터
     * @return TagType
     */
    public function create(array $data): TagType
    {
        return $this->tagTypeRepository->create($data);
    }

    /**
     * 태그 타입을 업데이트합니다.
     *
     * @param int $id 태그 타입 ID
     * @param array $data 업데이트할 데이터
     * @return TagType|null
     */
    public function update(int $id, array $data): ?TagType
    {
        return $this->tagTypeRepository->update($id, $data);
    }

    /**
     * 태그 타입을 삭제합니다.
     *
     * @param int $id 태그 타입 ID
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->tagTypeRepository->delete($id);
    }

    /**
     * 모든 태그 타입을 가져옵니다.
     *
     * @return Collection
     */
    public function getAll(): Collection
    {
        return $this->tagTypeRepository->getAll();
    }
}
