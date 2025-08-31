<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Raffle;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWinnerStatusRequest extends FormRequest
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
            'prize_status' => 'required|string|in:pending,delivered,expired',
            'tracking_number' => 'nullable|string',
            'prize_data' => 'nullable|array',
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
            'prize_status.required' => '상품 상태는 필수입니다.',
            'prize_status.in' => '상품 상태는 pending, delivered, expired 중 하나여야 합니다.',
            'tracking_number.string' => '운송장 번호는 문자열이어야 합니다.',
            'prize_data.array' => '상품 데이터는 배열 형식이어야 합니다.',
        ];
    }
} 