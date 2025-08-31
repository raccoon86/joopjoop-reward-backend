<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Point;

use Illuminate\Foundation\Http\FormRequest;

class GrantPointRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'points' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:system_reward,event_reward,admin_grant,promotion'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => '사용자 ID는 필수입니다.',
            'user_id.exists' => '존재하지 않는 사용자입니다.',
            'amount.required' => '포인트 금액은 필수입니다.',
            'amount.min' => '포인트 금액은 1 이상이어야 합니다.',
            'description.required' => '포인트 지급 사유는 필수입니다.',
            'type.required' => '포인트 지급 유형은 필수입니다.',
            'type.in' => '유효하지 않은 포인트 지급 유형입니다.',
        ];
    }
} 