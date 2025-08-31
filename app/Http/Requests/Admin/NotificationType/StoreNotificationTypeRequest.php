<?php

namespace App\Http\Requests\Admin\NotificationType;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class StoreNotificationTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:10|unique:notification_types',
            'color' => 'nullable|string|max:10',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '이름은 필수입니다.',
            'name.string' => '이름은 문자열이어야 합니다.',
            'name.max' => '이름은 최대 10자까지 입력 가능합니다.',
            'name.unique' => '이미 사용 중인 이름입니다.',
            'color.string' => '색상은 문자열이어야 합니다.',
            'color.max' => '색상은 최대 10자까지 입력 가능합니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
