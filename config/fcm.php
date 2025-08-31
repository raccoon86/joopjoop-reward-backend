<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging API Key or Service Account
    |--------------------------------------------------------------------------
    |
    | 이 설정은 Firebase 프로젝트의 인증 정보입니다.
    | - 서버 키를 사용하는 경우: Firebase 콘솔에서 얻은 API 키
    | - 서비스 계정을 사용하는 경우: JSON 서비스 계정 키 파일 경로
    |
    | https://console.firebase.google.com/project/_/settings/cloudmessaging
    |
    */
    'server_key' => env('GOOGLE_CREDENTIALS_PATH', env('FCM_SERVER_KEY', '')),

    /*
    |--------------------------------------------------------------------------
    | FCM API 엔드포인트
    |--------------------------------------------------------------------------
    |
    | FCM API 엔드포인트 URL
    | - 서버 키 인증 방식: https://fcm.googleapis.com/fcm/send
    | - 서비스 계정 인증 방식: https://fcm.googleapis.com/v1/projects/{project-id}/messages:send
    |
    */
    'api_url' => env('FIREBASE_URL', env('FCM_API_URL', 'https://fcm.googleapis.com/fcm/send')),

    /*
    |--------------------------------------------------------------------------
    | Sender ID
    |--------------------------------------------------------------------------
    |
    | Firebase 프로젝트 ID
    |
    */
    'sender_id' => env('FCM_SENDER_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | Default Time to Live (TTL)
    |--------------------------------------------------------------------------
    |
    | 메시지가 전송되지 않았을 때 FCM에서 보관하는 최대 시간(초)
    |
    */
    'ttl' => env('FCM_TTL', 2419200), // 4 weeks by default
    
    /*
    |--------------------------------------------------------------------------
    | Firebase 메시징 스코프
    |--------------------------------------------------------------------------
    |
    | Google OAuth 인증에 사용되는 Firebase 메시징 스코프
    |
    */
    'messaging_scope' => env('FIREBASE_SCOPE_MESSAGE_URL', 'https://www.googleapis.com/auth/firebase.messaging'),
]; 