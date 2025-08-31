<?php

declare(strict_types=1);

namespace App\Repositories\Fortune;

use App\Models\Fortune;
use Illuminate\Database\Eloquent\Collection;
use function App\Repositories\now;

class FortuneRepository
{
    /**
     * Fortune 모델 인스턴스
     *
     * @var Fortune
     */
    protected $model;

    /**
     * 생성자
     */
    public function __construct(Fortune $model)
    {
        $this->model = $model;
    }

    /**
     * 새로운 Fortune 레코드 생성
     *
     * @param array $data
     * @return Fortune
     */
    public function create(array $data): Fortune
    {
        return $this->model->create($data);
    }

    /**
     * ID로 Fortune 레코드 조회
     *
     * @param int $id
     * @return Fortune|null
     */
    public function findById(int $id): ?Fortune
    {
        return $this->model->find($id);
    }

    /**
     * 사용자 ID로 오늘 생성된 Fortune 레코드 조회
     *
     * @param int $userId
     * @return Fortune|null
     */
    public function findByUserIdWithTodayFortune(int $userId): ?Fortune
    {
        return $this->model->where('user_id', $userId)->whereDate('created_at', now())->first();
    }

    /**
     * 사용자 ID로 최신 Fortune 레코드 조회
     *
     * @param int $userId
     * @return Fortune|null
     */
    public function findLatestByUserId(int $userId): ?Fortune
    {
        return $this->model->where('user_id', $userId)
            ->latest()
            ->first();
    }

    /**
     * Fortune 레코드 업데이트
     *
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        return $this->model->where('id', $id)->update($data);
    }

    /**
     * Fortune 레코드 삭제
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->model->where('id', $id)->delete();
    }

    /**
     * 사용자 ID로 오늘 생성된 Fortune 레코드 조회
     *
     * @param int $userId
     * @return bool
     */
    public function checkFortune(int $userId): bool
    {
        return $this->model->where('user_id', $userId)->whereDate('created_at', now())->exists();
    }
}
