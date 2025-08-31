<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Partner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePartnerContactInquiryContentRequest extends FormRequest
{
    /**
     * 사용자가 이 요청을 할 수 있는지 결정합니다.
     */
    public function authorize(): bool
    {
        return true; // 실제 구현에서는 관리자 권한 확인 로직이 필요합니다.
    }

    /**
     * 요청에 적용되는 유효성 검사 규칙을 가져옵니다.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'inquiry_content' => [
                'required',
                'string',
                'max:255',
                Rule::unique('partner_contact_inquiry_contents', 'inquiry_content')->ignore($this->route('partner_contact_inquiry_content')),
            ],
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
            'inquiry_content.required' => '문의 내용은 필수입니다.',
            'inquiry_content.max' => '문의 내용은 최대 255자까지 입력 가능합니다.',
            'inquiry_content.unique' => '이미 존재하는 문의 내용입니다.',
        ];
    }
}
