<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\DeviceToken;

use Illuminate\Foundation\Http\FormRequest;

class RegisterDeviceTokenRequest extends FormRequest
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
            'token' => 'required|string|max:255',
            'device_id' => 'nullable|string|max:100',
            'device_type' => 'required|string|in:android,ios,web',
            'app_version' => 'nullable|string|max:20',
            'test_push' => 'nullable|boolean',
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
            'token.required' => '디바이스 토큰은 필수입니다.',
            'token.max' => '디바이스 토큰은 최대 255자까지 입력 가능합니다.',
            'device_type.required' => '디바이스 타입은 필수입니다.',
            'device_type.in' => '디바이스 타입은 android, ios, web 중 하나여야 합니다.',
        ];
    }
} 