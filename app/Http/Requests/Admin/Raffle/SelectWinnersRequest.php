<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Raffle;

use Illuminate\Foundation\Http\FormRequest;

class SelectWinnersRequest extends FormRequest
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
            'count' => 'required|integer|min:1',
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
            'count.required' => '당첨자 수는 필수입니다.',
            'count.integer' => '당첨자 수는 정수여야 합니다.',
            'count.min' => '당첨자 수는 최소 1명 이상이어야 합니다.',
        ];
    }
} 