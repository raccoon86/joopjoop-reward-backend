<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class PostbackRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // 인증 없이 접근 가능
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pubKey' => 'required|string|max:255',
            'userId' => 'required|string|max:255',
            'reward' => 'required|numeric|min:0|max:999999',
            'userReward' => 'required|numeric|min:0|max:999999',
            'transactionId' => 'required|string|max:255',
            'campaignTitle' => 'required|string|max:255',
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
            'pubKey.required' => 'pubKey는 필수 입력 항목입니다.',
            'pubKey.string' => 'pubKey는 문자열이어야 합니다.',
            'pubKey.max' => 'pubKey는 255자를 초과할 수 없습니다.',
            
            'userId.required' => 'userId는 필수 입력 항목입니다.',
            'userId.string' => 'userId는 문자열이어야 합니다.',
            'userId.max' => 'userId는 255자를 초과할 수 없습니다.',
            
            'reward.required' => 'reward는 필수 입력 항목입니다.',
            'reward.numeric' => 'reward는 숫자여야 합니다.',
            'reward.min' => 'reward는 0 이상이어야 합니다.',
            'reward.max' => 'reward는 999999를 초과할 수 없습니다.',
            
            'userReward.required' => 'userReward는 필수 입력 항목입니다.',
            'userReward.numeric' => 'userReward는 숫자여야 합니다.',
            'userReward.min' => 'userReward는 0 이상이어야 합니다.',
            'userReward.max' => 'userReward는 999999를 초과할 수 없습니다.',
            
            'transactionId.required' => 'transactionId는 필수 입력 항목입니다.',
            'transactionId.string' => 'transactionId는 문자열이어야 합니다.',
            'transactionId.max' => 'transactionId는 255자를 초과할 수 없습니다.',
            
            'campaignTitle.required' => 'campaignTitle는 필수 입력 항목입니다.',
            'campaignTitle.string' => 'campaignTitle는 문자열이어야 합니다.',
            'campaignTitle.max' => 'campaignTitle는 255자를 초과할 수 없습니다.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pubKey' => '퍼블릭 키',
            'userId' => '사용자 ID',
            'reward' => '리워드',
            'userReward' => '사용자 리워드',
            'transactionId' => '트랜잭션 ID',
            'campaignTitle' => '캠페인 제목',
        ];
    }
} 