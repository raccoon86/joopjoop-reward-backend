<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * 어드민 유저 정보 업데이트를 위한 Request 클래스
 */
class UserUpdateRequest extends FormRequest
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
        $userId = $this->route('id');

        return [
            'name' => 'nullable|string|max:100',
            'nickname' => 'nullable|string|max:50',
            'email' => 'nullable|email',
            'lunar_birth_date' => 'nullable|integer|digits:8',
            'is_leap_month' => 'nullable|integer|in:0,1',
            'user_role' => 'nullable|string|in:user,admin',
            'provider' => 'nullable|string|in:email,google,kakao,naver',
            'profile_photo_url' => 'nullable|string',
            'social_nickname' => 'nullable|string',
            'social_email' => 'nullable|string',
            'is_active' => 'nullable|integer|in:0,1',
            'is_marketing_agreed' => 'nullable|integer|in:0,1',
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
            'name.max' => '이름은 최대 100자까지 입력 가능합니다.',
            'nickname.max' => '닉네임은 최대 50자까지 입력 가능합니다.',
            'email.email' => '유효한 이메일 형식이 아닙니다.',
            'lunar_birth_date.digits' => '양력 생년월일은 8자리 숫자만 입력 가능합니다.',
            'is_leap_month.in' => '윤달 여부는 0 또는 1만 입력 가능합니다.',
            'user_role.in' => '사용자 역할은 user 또는 admin만 입력 가능합니다.',
            'provider.in' => '인증 방식은 email, google, kakao, naver만 입력 가능합니다.',
            'profile_photo_url' => '프로필 사진 URL이 유효하지 않습니다.',
            'is_active.in' => '활성화 여부는 0 또는 1만 입력 가능합니다.',
            'is_marketing_agreed.in' => '마케팅 동의 여부는 0 또는 1만 입력 가능합니다.',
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
            Log::debug('UserUpdateRequest: Original request data', ['data' => $this->all()]);

            // 불리언 값 변환
            $booleanFields = ['is_active', 'is_dormant', 'is_marketing_agreed'];

            foreach ($booleanFields as $field) {
                if ($this->has($field) && is_string($this->$field)) {
                    $this->merge([
                        $field => $this->$field === 'true' || $this->$field === '1',
                    ]);
                }
            }

            // 전화번호 형식 정리 (하이픈 제거)
            if ($this->has('phone_number') && is_string($this->phone_number)) {
                $this->merge([
                    'phone_number' => preg_replace('/[^0-9]/', '', $this->phone_number),
                ]);
            }

            // 디버깅: 처리된 요청 데이터 로깅
            Log::debug('UserUpdateRequest: Processed request data', ['data' => $this->all()]);
        } catch (\Exception $e) {
            Log::error('Error in UserUpdateRequest::prepareForValidation', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}
