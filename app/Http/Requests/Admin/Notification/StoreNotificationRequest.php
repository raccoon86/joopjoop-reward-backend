<?php

namespace App\Http\Requests\Admin\Notification;

use App\Http\Responses\ApiResponse;
use Illuminate\Foundation\Http\FormRequest;

class StoreNotificationRequest extends FormRequest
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
            'notification_type_id' => 'required|exists:notification_types,id',
            'thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'title' => 'required|string|max:255',
            'detail_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'content' => 'required|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'notification_type_id.required' => '공지사항 타입 ID는 필수입니다.',
            'notification_type_id.exists' => '존재하지 않는 공지사항 타입입니다.',
            'thumbnail.required' => '썸네일 이미지는 필수입니다.',
            'thumbnail.image' => '썸네일은 이미지 파일이어야 합니다.',
            'thumbnail.mimes' => '썸네일은 jpeg, png, jpg, gif 형식이어야 합니다.',
            'thumbnail.max' => '썸네일은 최대 2MB까지 업로드 가능합니다.',
            'title.required' => '제목은 필수입니다.',
            'title.string' => '제목은 문자열이어야 합니다.',
            'title.max' => '제목은 최대 255자까지 입력 가능합니다.',
            'detail_image.required' => '상세 이미지는 필수입니다.',
            'detail_image.image' => '상세 이미지는 이미지 파일이어야 합니다.',
            'detail_image.mimes' => '상세 이미지는 jpeg, png, jpg, gif 형식이어야 합니다.',
            'detail_image.max' => '상세 이미지는 최대 2MB까지 업로드 가능합니다.',
            'content.required' => '내용은 필수입니다.',
            'content.string' => '내용은 문자열이어야 합니다.',
            'start_date.required' => '시작일은 필수입니다.',
            'start_date.date' => '시작일은 날짜 형식이어야 합니다.',
            'end_date.required' => '종료일은 필수입니다.',
            'end_date.date' => '종료일은 날짜 형식이어야 합니다.',
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $error = $validator->errors()->first();
        throw new \Illuminate\Validation\ValidationException($validator, ApiResponse::fail($error, '유효성 검사 실패'));
    }
}
