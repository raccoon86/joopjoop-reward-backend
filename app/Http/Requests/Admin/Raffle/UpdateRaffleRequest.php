<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Raffle;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRaffleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'voucher_id' => 'exists:vouchers,id',
            'title' => 'string|max:255',
            'description' => 'nullable|string',
            'image_url' => 'nullable|string',
            'total_winners' => 'integer|min:1',
            'entry_limit_per_user' => 'integer|min:1',
            'entry_cost' => 'integer|min:0',
            'entry_cost_type' => 'string|in:point,ticket',
            'start_at' => 'date',
            'end_at' => 'date|after:start_at',
            'is_active' => 'boolean',
            'status' => 'string|in:pending,active,completed,canceled',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'voucher_id.exists' => '존재하지 않는 상품권입니다.',
            'title.max' => '제목은 최대 255자까지 입력 가능합니다.',
            'total_winners.min' => '당첨자 수는 최소 1명 이상이어야 합니다.',
            'entry_limit_per_user.min' => '사용자당 응모 제한 수는 최소 1회 이상이어야 합니다.',
            'entry_cost.min' => '응모 비용은 0 이상이어야 합니다.',
            'entry_cost_type.in' => '응모 비용 유형은 point 또는 ticket만 가능합니다.',
            'start_at.date' => '시작 날짜 형식이 올바르지 않습니다.',
            'end_at.date' => '종료 날짜 형식이 올바르지 않습니다.',
            'end_at.after' => '종료 날짜는 시작 날짜 이후여야 합니다.',
            'is_active.boolean' => '활성화 여부는 boolean 형식이어야 합니다.',
            'status.in' => '상태는 pending, active, completed, canceled 중 하나여야 합니다.',
        ];
    }
} 