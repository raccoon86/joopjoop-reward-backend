<?php

namespace App\Http\Requests\Admin\Shop;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Responses\ApiResponse;

class StoreShopRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:20'],
            'place_id' => ['nullable', 'string', 'max:255'],
            'place_url' => ['required', 'url', 'max:255'],
            'attraction' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '가맹점 이름은 필수입니다.',
            'address.required' => '주소는 필수입니다.',
            'phone_number.required' => '전화번호는 필수입니다.',
            'place_id.required' => '플레이스 ID는 필수입니다.',
            'place_url.required' => '플레이스 URL은 필수입니다.',
            'place_url.url' => '올바른 URL 형식이 아닙니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
