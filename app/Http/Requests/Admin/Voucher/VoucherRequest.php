<?php

namespace App\Http\Requests\Admin\Voucher;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class VoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'exchange_description' => 'nullable|string',
            'warning_description' => 'nullable|string',
            'guide_description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'nullable|boolean',
            'is_goal' => 'nullable|boolean',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'is_active' => filter_var($this->is_active, FILTER_VALIDATE_BOOLEAN),
            'is_goal' => filter_var($this->is_goal, FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function messages(): array
    {
        return [
            'name.required' => "이름은 필수입니다.",
            'name.string' => "이름은 문자열이어야 합니다.",
            'name.max' => "이름은 최대 255자까지 입력 가능합니다.",
            'description.string' => "설명은 문자열이어야 합니다.",
            'exchange_description.string' => "교환 설명은 문자열이어야 합니다.",
            'warning_description.string' => '경고 설명은 문자열이어야 합니다.',
            'guide_description.string' => '가이드 설명은 문자열이어야 합니다.',
            'image.image' => "이미지는 이미지 파일이어야 합니다.",
            'image.mimes' => "이미지는 jpeg, png, jpg, gif 형식이어야 합니다.",
            'image.max' => "이미지는 최대 2MB까지 업로드 가능합니다.",
            'is_active.required' => '활성화 여부는 필수입니다.',
            'is_goal.required' => '목표 여부는 필수입니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
