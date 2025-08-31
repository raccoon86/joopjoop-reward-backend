<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class GemUpgradeRequest extends FormRequest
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
            'gem_id' => 'required|integer',
            'use_enhancement_stone' => 'integer|min:0|max:1',
            'use_protection_stone' => 'integer|min:0|max:1',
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
            'use_enhancement_stone.integer' => '강화석 사용 여부는 0 또는 1 값이어야 합니다.',
            'use_protection_stone.integer' => '파괴방지석 사용 여부는 0 또는 1 값이어야 합니다.',
        ];
    }

    /**
     * 요청 데이터를 준비
     */
    protected function prepareForValidation(): void
    {
        // boolean 기본값 설정
        $this->merge([
            'use_enhancement_stone' => $this->integer('use_enhancement_stone', 0),
            'use_protection_stone' => $this->integer('use_protection_stone', 0),
        ]);
    }
} 