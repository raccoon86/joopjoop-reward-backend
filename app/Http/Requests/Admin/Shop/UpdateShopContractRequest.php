<?php

namespace App\Http\Requests\Admin\Shop;

use Illuminate\Foundation\Http\FormRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ShopContract;

class UpdateShopContractRequest extends FormRequest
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
            'visit_mission' => 'nullable|integer|min:0',
            'place_mission' => 'nullable|integer|min:0',
            'visit_mission_reward' => 'nullable|integer|min:0',
            'place_mission_reward' => 'nullable|integer|min:0',
            'contract_start_date' => 'nullable|date',
            'contract_end_date' => 'nullable|date|after_or_equal:contract_start_date',
            'status' => 'nullable|in:pending,active,suspended,expired',
            'content' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'contract_end_date.after_or_equal' => '계약 종료일은 계약 시작일 이후여야 합니다.',
            'visit_mission.min' => '트래픽 미션은 0보다 커야 합니다.',
            'place_mission.min' => '저장 미션은 0보다 커야 합니다.',
            'visit_mission_reward.min' => '트래픽 미션 보상은 0보다 커야 합니다.',
            'place_mission_reward.min' => '저장 미션 보상은 0보다 커야 합니다.',
            'status.in' => '계약 상태는 pending, active, suspended, expired 중 하나여야 합니다.',
            'content.string' => '계약 내용은 문자열이어야 합니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
