<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Responses\ApiResponse;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            'name' => 'required|string|max:255',
            'nickname' => 'required|string|max:255|unique:users',
            'phone_number' => 'nullable|string|max:20|unique:users',
            'gender' => 'nullable|in:male,female',
            'birth_date' => 'nullable|integer',
            'is_marketing_agreed' => 'nullable|boolean',
            'referral_code' => 'nullable|string|max:8',
            'phone_token' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => '이메일은 필수 입력 항목입니다.',
            'email.email' => '유효한 이메일 형식이어야 합니다.',
            'email.unique' => '이미 사용 중인 이메일입니다.',
            'password.required' => '비밀번호는 필수 입력 항목입니다.',
            'password.string' => '비밀번호는 문자열이어야 합니다.',
            'password.min' => '비밀번호는 최소 8자 이상이어야 합니다.',
            'name.required' => '이름은 필수 입력 항목입니다.',
            'name.string' => '이름은 문자열이어야 합니다.',
            'name.max' => '이름은 최대 255자까지 입력 가능합니다.',
            'nickname.required' => '닉네임은 필수 입력 항목입니다.',
            'nickname.string' => '닉네임은 문자열이어야 합니다.',
            'nickname.max' => '닉네임은 최대 255자까지 입력 가능합니다.',
            'nickname.unique' => '이미 사용 중인 닉네임입니다.',
            'phone_number.string' => '전화번호는 문자열이어야 합니다.',
            'phone_number.max' => '전화번호는 최대 20자까지 입력 가능합니다.',
            'phone_number.unique' => '이미 사용 중인 전화번호입니다.',
            'gender.in' => '성별은 male 또는 female 값만 허용됩니다.',
            'birth_date.integer' => '생년월일은 정수형이어야 합니다.',
            'is_marketing_agreed.boolean' => '마케팅 동의 여부는 true/false 값이어야 합니다.',
            'referral_code.string' => '추천인 코드는 문자열이어야 합니다.',
            'referral_code.max' => '추천인 코드는 최대 8자까지 입력 가능합니다.',
            'phone_token.string' => '본인 인증 ID는 문자열이어야 합니다.',
            'phone_token.max' => '본인 인증 ID는 최대 255자까지 입력 가능합니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
