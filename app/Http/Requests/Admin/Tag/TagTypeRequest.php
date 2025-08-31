<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Tag;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class TagTypeRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:7|regex:/^#[0-9A-F]{6}$/i',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '태그 타입 이름은 필수입니다.',
            'name.string' => '태그 타입 이름은 문자열이어야 합니다.',
            'name.max' => '태그 타입 이름은 최대 255자까지 가능합니다.',
            'color.required' => '색상은 필수입니다.',
            'color.string' => '색상은 문자열이어야 합니다.',
            'color.max' => '색상은 최대 7자까지 가능합니다.',
            'color.regex' => '색상은 유효한 HEX 색상 코드여야 합니다. (예: #FFFFFF)',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
