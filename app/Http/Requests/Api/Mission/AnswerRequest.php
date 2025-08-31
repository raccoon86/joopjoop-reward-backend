<?php

namespace App\Http\Requests\Api\Mission;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class AnswerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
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
            'mission_id' => 'required|integer|exists:missions,id',
            'user_answer' => 'nullable|string',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param \Illuminate\Contracts\Validation\Validator $validator
     * @return void
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }

    public function messages(): array
    {
        return [
            'mission_id.required' => '미션 ID는 필수입니다.',
            'mission_id.integer' => '미션 ID는 정수여야 합니다.',
            'mission_id.exists' => '존재하지 않는 미션입니다.',
            'user_answer.string' => '사용자 답변은 문자열이어야 합니다.',
        ];
    }
}
