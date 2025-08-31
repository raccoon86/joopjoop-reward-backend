<?php

declare(strict_types=1);

namespace App\Repositories\Tag;

use App\Models\TagType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TagTypeRepository
{
    /**
     * TagType 모델 인스턴스
     */
    protected TagType $model;

    /**
     * 생성자
     */
    public function __construct(TagType $model)
    {
        $this->model = $model;
    }

    /**
     * 모든 태그 타입을 페이지네이션하여 가져옵니다.
     *
     * @param int $perPage 페이지당 항목 수
     * @param int $page 페이지 번호
     * @param string|null $search 검색어
     * @return LengthAwarePaginator
     */
    public function getPaginated(int $perPage = 10, int $page = 1, ?string $search = null): LengthAwarePaginator
    {
        $query = $this->model->query();

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        return $query->orderBy('updated_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * ID로 태그 타입을 찾습니다.
     *
     * @param int $id 태그 타입 ID
     * @return TagType|null
     */
    public function findById(int $id): ?TagType
    {
        return $this->model->find($id);
    }

    /**
     * 새 태그 타입을 생성합니다.
     *
     * @param array $data 태그 타입 데이터
     * @return TagType
     */
    public function create(array $data): TagType
    {
        return $this->model->create($data);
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
        $tagType = $this->findById($id);

        if (!$tagType) {
            return null;
        }

        $tagType->update($data);
        return $tagType->fresh();
    }

    /**
     * 태그 타입을 삭제합니다.
     *
     * @param int $id 태그 타입 ID
     * @return bool
     */
    public function delete(int $id): bool
    {
        $tagType = $this->findById($id);

        if (!$tagType) {
            return false;
        }

        return $tagType->delete();
    }

    /**
     * 모든 태그 타입을 가져옵니다.
     *
     * @return Collection
     */
    public function getAll(): Collection
    {
        return $this->model->all();
    }
}
