<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Partner;

use Illuminate\Foundation\Http\FormRequest;

class StorePartnerContactRequest extends FormRequest
{
    /**
     * 사용자가 이 요청을 할 수 있는지 결정합니다.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 요청에 적용되는 유효성 검사 규칙을 가져옵니다.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'business_number' => ['required', 'string', 'max:10'],
            'phone' => ['required', 'string', 'max:20'],
            'is_privacy_agreed' => ['required', 'boolean', 'accepted'],
        ];
    }

    /**
     * 유효성 검사 메시지를 가져옵니다.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '이름은 필수입니다.',
            'name.max' => '이름은 최대 255자까지 입력 가능합니다.',
            'business_number.required' => '사업자 번호는 필수입니다.',
            'business_number.max' => '사업자 번호는 최대 10자까지 입력 가능합니다.',
            'phone.required' => '연락처는 필수입니다.',
            'phone.max' => '연락처는 최대 20자까지 입력 가능합니다.',
        ];
    }
}
