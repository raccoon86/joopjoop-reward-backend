<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Responses\ApiResponse;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => 'nullable|string|min:8',
            'nickname' => 'nullable|string|max:255|unique:users',
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => '비밀번호는 필수 입력 항목입니다.',
            'password.string' => '비밀번호는 문자열이어야 합니다.',
            'password.min' => '비밀번호는 최소 8자 이상이어야 합니다.',
            'nickname.required' => '닉네임은 필수 입력 항목입니다.',
            'nickname.string' => '닉네임은 문자열이어야 합니다.',
            'nickname.max' => '닉네임은 최대 255자까지 입력 가능합니다.',
            'nickname.unique' => '이미 사용 중인 닉네임입니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
