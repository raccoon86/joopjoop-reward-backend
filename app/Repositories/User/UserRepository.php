<?php

declare(strict_types=1);

namespace App\Repositories\User;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 어드민 유저 관리를 위한 Repository 구현체
 */
class UserRepository implements UserRepositoryInterface
{
    /**
     * User 모델 인스턴스
     *
     * @var User
     */
    protected User $model;

    /**
     * 생성자
     *
     * @param User $user
     */
    public function __construct(User $user)
    {
        $this->model = $user;
    }

    /**
     * 사용자 생성
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * 사용자 찾기
     */
    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function getUserByReferralCode(string $referralCode): ?User
    {
        return User::where('referral_code', $referralCode)->first();
    }

    /**
     * 사용자 업데이트
     */
    public function update(int $id, array $data): bool
    {
        return User::where('id', $id)->update($data);
    }

    /**
     * 사용자 삭제
     */
    public function delete(int $id): bool
    {
        return User::where('id', $id)->delete();
    }

    /**
     * 전화번호로 사용자 존재 여부 확인
     */
    public function existsByPhoneNumber(string $phoneNumber): bool
    {
        return User::where('phone_number', $phoneNumber)->exists();
    }

    /**
     * 추천 코드로 사용자 존재 여부 확인
     */
    public function existsByReferralCode(string $referralCode): bool
    {
        return User::where('referral_code', $referralCode)->exists();
    }

    /**
     * 전화 토큰으로 사용자 수 조회
     */
    public function countByPhoneToken(string $phoneToken): int
    {
        return User::where('phone_token', $phoneToken)->count();
    }

    /**
     * 닉네임으로 사용자 존재 여부 확인
     */
    public function existsByNickname(string $nickname): bool
    {
        return User::where('nickname', $nickname)->exists();
    }

    /**
     * 전화번호로 사용자 찾기
     */
    public function findByPhoneNumber(string $phoneNumber): ?User
    {
        return User::where('phone_number', $phoneNumber)->first();
    }

    /**
     * 추천 코드로 사용자 찾기
     */
    public function findByReferralCode(string $referralCode): ?User
    {
        return User::where('referral_code', $referralCode)->first();
    }

    /**
     * 이메일로 사용자 찾기
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function getAllActiveUsers(): Collection
    {
        return User::where('is_active', true)->get();
    }

    /**
     * 전체 가입 유저수 조회
     *
     * @return int
     */
    public function getTotalUserCount(): int
    {
        return User::count();
    }

    /**
     * 오늘 가입한 유저수 조회
     *
     * @return int
     */
    public function getTodayRegisteredUserCount(): int
    {
        return User::whereDate('created_at', Carbon::today())->count();
    }

    /**
     * 기간별 가입 유저수 조회
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return int
     */
    public function getUserCountByDateRange(Carbon $startDate, Carbon $endDate): int
    {
        return User::whereBetween('created_at', [$startDate, $endDate])->count();
    }

    /**
     * 모든 사용자를 페이지네이션하여 조회합니다.
     * 필터링 및 검색 기능을 지원합니다.
     *
     * @param array $filters 필터링 조건
     * @param int $perPage 페이지당 항목 수
     * @return LengthAwarePaginator
     */
    public function getAllUsers(array $filters = [], int $perPage = 15, int $page = 1): LengthAwarePaginator
    {
        try {
            // 디버깅: 필터 파라미터 로깅
            Log::debug('User filter parameters', ['filters' => $filters]);

            $query = $this->model->query();

            // 이름 또는 닉네임으로 검색
            if (isset($filters['search']) && !empty($filters['search'])) {
                $searchTerm = $filters['search'];
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                      ->orWhere('nickname', 'like', "%{$searchTerm}%")
                      ->orWhere('email', 'like', "%{$searchTerm}%")
                      ->orWhere('phone_number', 'like', "%{$searchTerm}%");
                });
            }

            // 활성 상태로 필터링
            if (isset($filters['is_active']) && $filters['is_active'] !== '') {
                $query->where('is_active', $filters['is_active']);
            }

            // 성별로 필터링
            if (isset($filters['gender']) && !empty($filters['gender'])) {
                $query->where('gender', $filters['gender']);
            }

            // 정렬 기준 설정
            $sortField = $filters['sort_by'] ?? 'created_at';
            $sortDirection = $filters['sort_direction'] ?? 'desc';
            $query->orderBy($sortField, $sortDirection);

            // 디버깅: 최종 SQL 쿼리 로깅
            $sqlWithBindings = vsprintf(str_replace('?', "'%s'", $query->toSql()), $query->getBindings());
            Log::debug('User repository SQL query', ['sql' => $sqlWithBindings]);

            return $query->paginate($perPage, ['*'], 'page', $page);
        } catch (\Exception $e) {
            Log::error('Error in UserRepository::getAllUsers', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'filters' => $filters
            ]);

            // 에러 발생 시 빈 페이지네이터 반환
            return new LengthAwarePaginator([], 0, $perPage);
        }
    }

    /**
     * ID로 사용자를 조회합니다.
     *
     * @param int $id 사용자 ID
     * @return User|null
     */
    public function getUserById(int $id): ?User
    {
        try {
            Log::debug('Fetching user by ID', ['id' => $id]);
            return $this->model->find($id);
        } catch (\Exception $e) {
            Log::error('Error in UserRepository::getUserById', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);
            return null;
        }
    }

    /**
     * 사용자 정보를 업데이트합니다.
     *
     * @param int $id 사용자 ID
     * @param array $data 업데이트할 데이터
     * @return bool
     */
    public function updateUser(int $id, array $data): bool
    {
        try {
            Log::debug('Updating user', ['id' => $id, 'data' => $data]);

            $user = $this->getUserById($id);
            if (!$user) {
                Log::warning('User not found for update', ['id' => $id]);
                return false;
            }

            return $user->update($data);
        } catch (\Exception $e) {
            Log::error('Error in UserRepository::updateUser', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id,
                'data' => $data
            ]);
            return false;
        }
    }

    /**
     * 사용자를 비활성화합니다.
     *
     * @param int $id 사용자 ID
     * @return bool
     */
    public function deactivateUser(int $id): bool
    {
        try {
            Log::debug('Deactivating user', ['id' => $id]);

            return $this->updateUser($id, [
                'is_active' => false
            ]);
        } catch (\Exception $e) {
            Log::error('Error in UserRepository::deactivateUser', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);
            return false;
        }
    }

    /**
     * 사용자를 활성화합니다.
     *
     * @param int $id 사용자 ID
     * @return bool
     */
    public function activateUser(int $id): bool
    {
        try {
            Log::debug('Activating user', ['id' => $id]);

            return $this->updateUser($id, [
                'is_active' => true,
                'is_dormant' => false
            ]);
        } catch (\Exception $e) {
            Log::error('Error in UserRepository::activateUser', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);
            return false;
        }
    }
}
