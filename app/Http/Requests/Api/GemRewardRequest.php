<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class GemRewardRequest extends FormRequest
{
    /**
     * 사용자가 이 요청을 수행할 권한이 있는지 확인
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * 요청에 적용되는 유효성 검사 규칙
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * 유효성 검사 오류 메시지
     */
    public function messages(): array
    {
        return [
            'reward_type.in' => '유효하지 않은 보상 타입입니다.',
        ];
    }
}
