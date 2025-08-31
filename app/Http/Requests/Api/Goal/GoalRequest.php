<?php

namespace App\Http\Requests\Api\Goal;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class GoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'voucher_id' => 'required|integer',
            'value' => 'required|integer',
            'voucher_code' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'voucher_id.required' => '상품권 ID는 필수입니다.',
            'voucher_id.integer' => '상품권 ID는 정수여야 합니다.',
            'value.required' => '상품권 금액은 필수입니다.',
            'value.integer' => '상품권 금액은 정수여야 합니다.',
            'voucher_code.required' => '상품권 코드는 필수입니다.',
            'voucher_code.string' => '상품권 코드는 문자열이어야 합니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
