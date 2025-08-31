<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Raffle;

use Illuminate\Foundation\Http\FormRequest;

class StoreRaffleRequest extends FormRequest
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
            'episode' => 'required|integer|min:1',
            'voucher_id' => 'required|integer|min:1',
            'voucher_value' => 'required|integer|min:0',
            'total_winners' => 'required|integer|min:1',
            'entry_limit_per_user' => 'required|integer|min:1',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'is_active' => 'boolean',
            'status' => 'string|in:pending,active',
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
            'episode.required' => '회차는 필수입니다.',
            'episode.integer' => '회차는 정수여야 합니다.',
            'episode.min' => '회차는 최소 1 이상이어야 합니다.',
            'voucher_id.required' => '상품권 ID는 필수입니다.',
            'voucher_id.integer' => '상품권 ID는 정수여야 합니다.',
            'voucher_id.min' => '상품권 ID는 최소 1 이상이어야 합니다.',
            'voucher_value.required' => '상품권 가치는 필수입니다.',
            'voucher_value.integer' => '상품권 가치는 정수여야 합니다.',
            'voucher_value.min' => '상품권 가치는 최소 0 이상이어야 합니다.',
            'total_winners.required' => '당첨자 수는 필수입니다.',
            'total_winners.integer' => '당첨자 수는 정수여야 합니다.',
            'total_winners.min' => '당첨자 수는 최소 1명 이상이어야 합니다.',
            'entry_limit_per_user.required' => '사용자당 응모 제한 수는 필수입니다.',
            'entry_limit_per_user.integer' => '사용자당 응모 제한 수는 정수여야 합니다.',
            'entry_limit_per_user.min' => '사용자당 응모 제한 수는 최소 1회 이상이어야 합니다.',
            'start_at.required' => '시작 날짜는 필수입니다.',
            'start_at.date' => '시작 날짜 형식이 올바르지 않습니다.',
            'end_at.required' => '종료 날짜는 필수입니다.',
            'end_at.date' => '종료 날짜 형식이 올바르지 않습니다.',
            'end_at.after' => '종료 날짜는 시작 날짜 이후여야 합니다.',
            'is_active.boolean' => '활성화 여부는 boolean 형식이어야 합니다.',
            'status.in' => '상태는 pending 또는 active만 가능합니다.',
        ];
    }
} 