<?php

namespace App\Http\Requests\Admin\Shop;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Shop;

class UpdateShopRequest extends FormRequest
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
            'name' => ['nullable', 'string', 'max:255'],
            'shop_type_id' => ['nullable', 'exists:shop_types,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'place_id' => ['nullable', 'string', 'max:255'],
            'place_url' => ['nullable', 'url', 'max:255'],
            'attraction' => ['nullable', 'string', 'max:255'],
            'mission_active_status' => ['nullable', 'string', 'in:' . implode(',', Shop::MISSION_ACTIVE_STATUS_LIST)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '가맹점 이름은 필수입니다.',
            'shop_type_id.required' => '가맹점 카테고리는 필수입니다.',
            'shop_type_id.exists' => '존재하지 않는 가맹점 카테고리입니다.',
            'address.required' => '주소는 필수입니다.',
            'phone_number.required' => '전화번호는 필수입니다.',
            'place_id.required' => '플레이스 ID는 필수입니다.',
            'place_url.required' => '플레이스 URL은 필수입니다.',
            'place_url.url' => '올바른 URL 형식이 아닙니다.',
            'mission_active_status.in' => '유효하지 않은 미션 상태입니다.',
            'is_active.boolean' => '유효하지 않은 활성화 상태입니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
