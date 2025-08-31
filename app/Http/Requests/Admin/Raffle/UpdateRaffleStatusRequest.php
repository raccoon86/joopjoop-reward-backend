<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Raffle;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRaffleStatusRequest extends FormRequest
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
            'status' => 'required|string|in:pending,active,completed,canceled',
            'is_active' => 'boolean',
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
            'status.required' => '상태는 필수입니다.',
            'status.in' => '상태는 pending, active, completed, canceled 중 하나여야 합니다.',
            'is_active.boolean' => '활성화 여부는 boolean 형식이어야 합니다.',
        ];
    }
} 