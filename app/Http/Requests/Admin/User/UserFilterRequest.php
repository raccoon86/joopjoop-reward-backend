<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

/**
 * 어드민 유저 필터링을 위한 Request 클래스
 */
class UserFilterRequest extends FormRequest
{
    /**
     * 사용자가 이 요청을 할 수 있는 권한이 있는지 확인합니다.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        // 실제 구현에서는 어드민 권한 체크 로직 추가
        return true;
    }

    /**
     * 요청에 적용되는 유효성 검사 규칙을 가져옵니다.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'gender' => 'nullable|string|in:male,female',
            'sort_by' => 'nullable|string|in:id,name,nickname,email,created_at,last_login_at',
            'sort_direction' => 'nullable|string|in:asc,desc',
            'per_page' => 'nullable|integer|min:5|max:100',
            'page' => 'nullable|integer|min:1',
        ];
    }

    /**
     * 유효성 검사 실패 시 반환할 메시지를 지정합니다.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.max' => '검색어는 최대 100자까지 입력 가능합니다.',
            'gender.in' => '유효하지 않은 성별입니다.',
            'sort_by.in' => '유효하지 않은 정렬 필드입니다.',
            'sort_direction.in' => '정렬 방향은 asc 또는 desc만 가능합니다.',
            'per_page.integer' => '페이지당 항목 수는 정수여야 합니다.',
            'per_page.min' => '페이지당 항목 수는 최소 5개 이상이어야 합니다.',
            'per_page.max' => '페이지당 항목 수는 최대 100개까지 가능합니다.',
            'page.integer' => '페이지는 정수여야 합니다.',
            'page.min' => '페이지는 최소 1페이지 이상이어야 합니다.',
        ];
    }

    /**
     * 유효성 검사 전에 데이터를 준비합니다.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        try {
            // 디버깅: 원본 요청 데이터 로깅
            Log::debug('UserFilterRequest: Original request data', ['data' => $this->all()]);

            // 불리언 값 변환
            if ($this->has('is_active') && is_string($this->is_active)) {
                $this->merge([
                    'is_active' => $this->is_active === 'true' || $this->is_active === '1',
                ]);
            }
            // 정렬 방향 소문자로 변환
            if ($this->has('sort_direction')) {
                $this->merge([
                    'sort_direction' => strtolower($this->sort_direction),
                ]);
            }

            // 디버깅: 처리된 요청 데이터 로깅
            Log::debug('UserFilterRequest: Processed request data', ['data' => $this->all()]);
        } catch (\Exception $e) {
            Log::error('Error in UserFilterRequest::prepareForValidation', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
