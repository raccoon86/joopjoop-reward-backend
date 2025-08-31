<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class GemSellRequest extends FormRequest
{
    /**
     * 사용자가 이 요청을 수행할 권한이 있는지 결정
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 요청에 적용되는 유효성 검사 규칙을 가져오기
     */
    public function rules(): array
    {
        return [
            'gem_id' => 'required|integer|exists:gems,id',
        ];
    }

    /**
     * 커스텀 오류 메시지
     */
    public function messages(): array
    {
        return [
            'gem_id.required' => '보석 ID는 필수입니다.',
            'gem_id.integer' => '보석 ID는 정수여야 합니다.',
            'gem_id.exists' => '존재하지 않는 보석입니다.',
        ];
    }
} 