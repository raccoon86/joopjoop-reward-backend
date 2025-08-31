<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\User;
use App\Repositories\User\UserRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * 어드민 유저 관리를 위한 Service 구현체
 */
class UserService implements UserServiceInterface
{
    /**
     * 유저 Repository 인스턴스
     *
     * @var UserRepository
     */
    protected UserRepository $userRepository;

    /**
     * 생성자
     *
     * @param UserRepository $userRepository
     */
    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function getProfiles(): array
    {
        $profiles = [
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/1.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/2.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/3.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/4.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/5.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/6.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/7.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/8.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/9.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/10.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/11.png",
            "https://s3.ap-northeast-2.amazonaws.com/s3.joop/zodiacs/12.png",
        ];
        return $profiles;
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
            // 디버깅: 서비스 레이어에서 필터 파라미터 로깅
            Log::debug('UserService: Getting all users with filters', ['filters' => $filters, 'perPage' => $perPage]);

            // 필터 유효성 검사 및 전처리
            $validatedFilters = $this->validateAndProcessFilters($filters);

            return $this->userRepository->getAllUsers($validatedFilters, $perPage, $page);
        } catch (\Exception $e) {
            Log::error('Error in UserService::getAllUsers', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'filters' => $filters
            ]);

            // 에러 발생 시 빈 페이지네이터 반환
            return new LengthAwarePaginator([], 0, $perPage);
        }
    }

    /**
     * 필터 유효성 검사 및 전처리를 수행합니다.
     *
     * @param array $filters 원본 필터 배열
     * @return array 처리된 필터 배열
     */
    private function validateAndProcessFilters(array $filters): array
    {
        $processedFilters = [];

        // 검색어 처리
        if (isset($filters['search']) && !empty($filters['search'])) {
            $processedFilters['search'] = trim($filters['search']);
        }

        // 불리언 값 처리
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $processedFilters['is_active'] = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        // 성별 처리
        if (isset($filters['gender']) && !empty($filters['gender'])) {
            $validGenders = ['male', 'female'];
            if (in_array($filters['gender'], $validGenders)) {
                $processedFilters['gender'] = $filters['gender'];
            }
        }

        // 정렬 필드 처리
        if (isset($filters['sort_by']) && !empty($filters['sort_by'])) {
            $validSortFields = ['id', 'name', 'nickname', 'email', 'created_at', 'last_login_at'];
            if (in_array($filters['sort_by'], $validSortFields)) {
                $processedFilters['sort_by'] = $filters['sort_by'];
            } else {
                $processedFilters['sort_by'] = 'created_at';
            }
        } else {
            $processedFilters['sort_by'] = 'created_at';
        }

        // 정렬 방향 처리
        if (isset($filters['sort_direction']) && !empty($filters['sort_direction'])) {
            $processedFilters['sort_direction'] = strtolower($filters['sort_direction']) === 'asc' ? 'asc' : 'desc';
        } else {
            $processedFilters['sort_direction'] = 'desc';
        }

        // 디버깅: 처리된 필터 로깅
        Log::debug('Processed filters', ['original' => $filters, 'processed' => $processedFilters]);

        return $processedFilters;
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
            Log::debug('UserService: Getting user by ID', ['id' => $id]);

            $user = $this->userRepository->getUserById($id);

            if (!$user) {
                Log::warning('User not found', ['id' => $id]);
            }

            return $user;
        } catch (\Exception $e) {
            Log::error('Error in UserService::getUserById', [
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
            Log::debug('UserService: Updating user', ['id' => $id, 'data' => $data]);

            // 업데이트 가능한 필드 필터링
            $allowedFields = [
                'name',
                'nickname',
                'email',
                'lunar_birth_date',
                'is_leap_month',
                'user_role',
                'provider',
                'profile_photo_url',
                'social_nickname',
                'social_email',
                'is_active',
                'is_marketing_agreed'
            ];

            $filteredData = array_intersect_key($data, array_flip($allowedFields));

            if (empty($filteredData)) {
                Log::warning('No valid fields to update', ['id' => $id, 'data' => $data]);
                return false;
            }

            return $this->userRepository->updateUser($id, $filteredData);
        } catch (\Exception $e) {
            Log::error('Error in UserService::updateUser', [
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
            Log::debug('UserService: Deactivating user', ['id' => $id]);

            $user = $this->getUserById($id);
            if (!$user) {
                Log::warning('Cannot deactivate: User not found', ['id' => $id]);
                return false;
            }

            if (!$user->is_active) {
                Log::info('User already deactivated', ['id' => $id]);
                return true;
            }

            return $this->userRepository->deactivateUser($id);
        } catch (\Exception $e) {
            Log::error('Error in UserService::deactivateUser', [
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
            Log::debug('UserService: Activating user', ['id' => $id]);

            $user = $this->getUserById($id);
            if (!$user) {
                Log::warning('Cannot activate: User not found', ['id' => $id]);
                return false;
            }

            if ($user->is_active && !$user->is_dormant) {
                Log::info('User already active', ['id' => $id]);
                return true;
            }

            return $this->userRepository->activateUser($id);
        } catch (\Exception $e) {
            Log::error('Error in UserService::activateUser', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'id' => $id
            ]);
            return false;
        }
    }

    /**
     * 사용자의 티켓 수 조회
     *
     * @param int $userId
     * @return int
     */
    public function getUserTickets(int $userId): int
    {
        $user = $this->userRepository->find($userId);
        if (!$user) {
            throw new \Exception('사용자를 찾을 수 없습니다.');
        }

        return $user->currency->tickets;
    }

    /**
     * 대시보드용 유저 통계 조회
     *
     * @return array
     */
    public function getDashboardUserStats(): array
    {
        try {
            return [
                'total_users' => $this->userRepository->getTotalUserCount(),
                'today_registered_users' => $this->userRepository->getTodayRegisteredUserCount(),
                'this_week_registered_users' => $this->getThisWeekRegisteredUserCount(),
                'this_month_registered_users' => $this->getThisMonthRegisteredUserCount(),
            ];
        } catch (\Exception $e) {
            throw new \Exception('유저 통계 조회 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }

    /**
     * 이번 주 가입한 유저수 조회
     *
     * @return int
     */
    private function getThisWeekRegisteredUserCount(): int
    {
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();

        return $this->userRepository->getUserCountByDateRange($startOfWeek, $endOfWeek);
    }

    /**
     * 이번 달 가입한 유저수 조회
     *
     * @return int
     */
    private function getThisMonthRegisteredUserCount(): int
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        return $this->userRepository->getUserCountByDateRange($startOfMonth, $endOfMonth);
    }

    /**
     * 전체 가입 유저수 조회
     *
     * @return int
     */
    public function getTotalUserCount(): int
    {
        return $this->userRepository->getTotalUserCount();
    }

    /**
     * 오늘 가입한 유저수 조회
     *
     * @return int
     */
    public function getTodayRegisteredUserCount(): int
    {
        return $this->userRepository->getTodayRegisteredUserCount();
    }
}
