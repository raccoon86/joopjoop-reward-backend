<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Voucher;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class VoucherValueRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'voucher_id' => 'required|exists:vouchers,id',
            'voucher_code' => 'required|string|max:255',
            'value' => 'required|integer|min:1',
            'limit_day' => 'required|integer|min:1',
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
            'voucher_id.required' => '바우처 ID는 필수 입력 항목입니다.',
            'voucher_id.exists' => '존재하지 않는 바우처 ID입니다.',
            'voucher_code.required' => '바우처 코드는 필수 입력 항목입니다.',
            'voucher_code.string' => '바우처 코드는 문자열이어야 합니다.',
            'value.required' => '바우처 값은 필수 입력 항목입니다.',
            'value.integer' => '바우처 값은 숫자여야 합니다.',
            'value.min' => '바우처 값은 최소 1 이상이어야 합니다.',
            'limit_day.required' => '유효기간은 필수 입력 항목입니다.',
            'limit_day.integer' => '유효기간은 숫자여야 합니다.',
            'limit_day.min' => '유효기간은 최소 1 이상이어야 합니다.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param \Illuminate\Contracts\Validation\Validator $validator
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
