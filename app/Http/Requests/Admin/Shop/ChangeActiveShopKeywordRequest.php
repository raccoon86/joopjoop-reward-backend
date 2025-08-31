<?php

namespace App\Http\Requests\Admin\Shop;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class ChangeActiveShopKeywordRequest extends FormRequest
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
            'is_active' => 'required|boolean'
        ];
    }

    public function messages(): array
    {
        return [
            'is_active.required' => '사용여부는 필수입니다.',
            'is_active.boolean' => '사용여부는 허용 불가능한 타입입니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
