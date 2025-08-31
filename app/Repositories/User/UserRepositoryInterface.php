<?php

declare(strict_types=1);

namespace App\Repositories\User;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * 어드민 유저 관리를 위한 Repository 인터페이스
 */
interface UserRepositoryInterface
{
    /**
     * 모든 사용자를 페이지네이션하여 조회합니다.
     *
     * @param array $filters 필터링 조건
     * @param int $perPage 페이지당 항목 수
     * @return LengthAwarePaginator
     */
    public function getAllUsers(array $filters = [], int $perPage = 10, int $page = 1): LengthAwarePaginator;

    /**
     * ID로 사용자를 조회합니다.
     *
     * @param int $id 사용자 ID
     * @return User|null
     */
    public function getUserById(int $id): ?User;

    /**
     * 사용자 정보를 업데이트합니다.
     *
     * @param int $id 사용자 ID
     * @param array $data 업데이트할 데이터
     * @return bool
     */
    public function updateUser(int $id, array $data): bool;

    /**
     * 사용자를 비활성화합니다.
     *
     * @param int $id 사용자 ID
     * @return bool
     */
    public function deactivateUser(int $id): bool;

    /**
     * 사용자를 활성화합니다.
     *
     * @param int $id 사용자 ID
     * @return bool
     */
    public function activateUser(int $id): bool;
}
