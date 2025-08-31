<?php

namespace App\Http\Controllers\Api;

use App\Facades\Fcm;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Google\Client as GoogleClient;

class FcmTestController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/fcm-test",
     *     summary="FCM 서비스 테스트",
     *     tags={"FCM"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="token", type="string", example="device_token", description="FCM 디바이스 토큰"),
     *             @OA\Property(property="topic", type="string", example="news", description="FCM 토픽(선택사항)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="FCM 테스트 알림 발송 시도",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="FCM 테스트 알림 발송 시도"),
     *             @OA\Property(property="result", type="array", @OA\Items(type="string"))
     *         )    
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="FCM 테스트 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="FCM 테스트 실패")
     *         )
     *     )
     * )
     */
    public function test(Request $request): JsonResponse
    {
        try {
            // 요청 정보 로깅
            $token = $request->input('token');
            $topic = $request->input('topic');
            
            // 직접 토큰 발급 테스트
            $accessToken = $this->getFireBaseAccessToken();
            
            // FCM 설정 값 로깅
            $fcmSettings = [
                'credentials_path' => config('fcm.server_key'),
                'api_url' => config('fcm.api_url'),
                'ttl' => config('fcm.ttl'),
                'messaging_scope' => config('fcm.messaging_scope'),
                'access_token_retrieved' => !empty($accessToken)
            ];
            Log::debug('FCM 설정', $fcmSettings);
            
            // Facade를 통한 푸시 메시지 전송
            $result = null;
            
            if ($topic) {
                // 토픽으로 전송
                $result = Fcm::sendToTopic(
                    $topic,
                    '토픽 테스트 제목',
                    '토픽으로 보내는 테스트 메시지입니다.',
                    ['type' => 'topic_test', 'send_time' => now()->toIso8601String()]
                );
                Log::debug('토픽 푸시 결과', $result);
            } elseif ($token) {
                // 토큰으로 전송
                $result = Fcm::sendToDevice(
                    $token,
                    '테스트 제목',
                    '테스트 메시지 내용입니다.',
                    ['type' => 'test', 'send_time' => now()->toIso8601String()]
                );
                Log::debug('토큰 푸시 결과', $result);
            } else {
                Log::warning('토큰과 토픽이 모두 제공되지 않음');
                $result = ['success' => false, 'error' => '토큰 또는 토픽을 제공해야 합니다.'];
            }
            
            return ApiResponse::success([
                'message' => 'FCM 테스트 알림 발송 시도',
                'result' => $result,
                'access_token_retrieved' => !empty($accessToken),
                'settings' => $fcmSettings
            ]);
        } catch (\Throwable $e) {
            Log::error('FCM 테스트 예외 발생', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return ApiResponse::error([
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ], 'FCM 테스트 실패');
        }
    }
    
    /**
     * @OA\Post(
     *     path="/api/fcm-direct-test",
     *     summary="FCM 직접 호출 테스트",
     *     tags={"FCM"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="token", type="string", example="device_token", description="FCM 디바이스 토큰"),
     *             @OA\Property(property="topic", type="string", example="news", description="FCM 토픽(선택사항)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="FCM 직접 호출 테스트",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Firebase notification sent successfully!!")
     *         )    
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="FCM 직접 호출 실패",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Error: Something went wrong")
     *         )
     *     )
     * )
     */
    public function sendPushNotification(Request $request): JsonResponse
    {
        try {
            $token = $request->input('token');
            $topic = $request->input('topic', '12300'); // 기본값 사용
            
            Log::debug('FCM 직접 호출 테스트 시작', [
                'token' => $token,
                'topic' => $topic
            ]);
            
            // 1. 자격 증명 파일 확인 및 project_id 추출
            $credentialsPath = null;
            $projectId = null;
            
            // 가능한 경로에서 자격 증명 파일 찾기
            $credPath = env('GOOGLE_CREDENTIALS_PATH', 'storage/credentials/joopjoop-firebase.json');
            $possiblePaths = [
                $credPath,  // 환경 변수에 설정된 경로
                base_path($credPath),  // 프로젝트 루트 기준
                storage_path('app/public/credentials/joopjoop-firebase.json'),  // storage/app/public 경로
                storage_path('credentials/joopjoop-firebase.json'),  // storage 경로
                public_path('storage/credentials/joopjoop-firebase.json'),  // public/storage 경로
                public_path($credPath),  // public 기준
            ];
            
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $credentialsPath = $path;
                    break;
                }
            }
            
            if ($credentialsPath) {
                // 자격 증명 파일에서 project_id 추출
                $jsonContents = file_get_contents($credentialsPath);
                $credentials = json_decode($jsonContents, true);
                if (isset($credentials['project_id'])) {
                    $projectId = $credentials['project_id'];
                    Log::debug('Firebase 프로젝트 ID 추출 성공', [
                        'project_id' => $projectId
                    ]);
                }
            }
            
            // 2. 액세스 토큰 발급
            $accessToken = $this->getFireBaseAccessToken();
            
            if (empty($accessToken)) {
                return ApiResponse::error([
                    'message' => 'Firebase 액세스 토큰을 가져올 수 없습니다.'
                ], 'FCM 직접 호출 실패');
            }
            
            // 3. FCM API URL 설정
            $url = config('fcm.api_url');

            // 4. 메시지 본문 구성
            $messageData = [
                $token ? "token" : "topic" => $token ?: $topic,
                "data" => [
                    "click_action" => "FLUTTER_NOTIFICATION_CLICK",
                    "status" => "done",
                    "sound" => "notification_alert.mp3",
                    "vibrate" => "300",
                    "priority" => "high",
                ],
                "notification" => [
                    "title" => "직접 호출 테스트",
                    "body" => "FCM 직접 호출 테스트 메시지입니다!",
                ],
            ];
            
            // project_id를 명시적으로 포함
            if ($projectId) {
                $messageData['fcm_options'] = [
                    "analytics_label" => "직접테스트"
                ];
            }
            
            $postData = [
                "message" => $messageData
            ];
            
            // 5. API 요청 전송
            $data = json_encode($postData);
            $crl = curl_init();
            
            $headers = [
                'Content-type: application/json',
                'Authorization: Bearer ' . $accessToken
            ];

            Log::debug('FCM 직접 호출 데이터', [
                'url' => $url,
                'payload' => $postData,
                'project_id' => $projectId,
                'token_length' => strlen($accessToken)
            ]);
            
            curl_setopt($crl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($crl, CURLOPT_URL, $url);
            curl_setopt($crl, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($crl, CURLOPT_POST, true);
            curl_setopt($crl, CURLOPT_POSTFIELDS, $data);
            curl_setopt($crl, CURLOPT_RETURNTRANSFER, true);
            
            $response = curl_exec($crl);
            $statusCode = curl_getinfo($crl, CURLINFO_HTTP_CODE);
            $error = curl_error($crl);
            curl_close($crl);
            
            Log::debug('FCM 직접 호출 결과', [
                'status_code' => $statusCode,
                'response' => $response,
                'error' => $error
            ]);
            
            if ($statusCode >= 200 && $statusCode < 300) {
                return ApiResponse::success([
                    'message' => 'Firebase notification sent successfully!!',
                    'response' => json_decode($response, true)
                ]);
            } else {
                return ApiResponse::error([
                    'message' => 'Failed to send notification',
                    'status_code' => $statusCode,
                    'response' => json_decode($response, true),
                    'error' => $error
                ], 'FCM 직접 호출 실패');
            }
        } catch (\Exception $e) {
            Log::error('FCM 직접 호출 예외 발생', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return ApiResponse::error([
                'message' => $e->getMessage()
            ], 'Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Firebase 액세스 토큰 가져오기
     * 
     * @return string
     */
    private function getFireBaseAccessToken(): string
    {
        try {
            // 가능한 모든 경로를 확인
            $credPath = env('GOOGLE_CREDENTIALS_PATH', 'storage/credentials/joopjoop-firebase.json');
            $possiblePaths = [
                $credPath,  // 환경 변수에 설정된 경로
                base_path($credPath),  // 프로젝트 루트 기준
                storage_path('app/public/credentials/joopjoop-firebase.json'),  // storage/app/public 경로
                storage_path('credentials/joopjoop-firebase.json'),  // storage 경로
                public_path('storage/credentials/joopjoop-firebase.json'),  // public/storage 경로
                public_path($credPath),  // public 기준
            ];
            
            $credentialsFilePath = null;
            
            foreach ($possiblePaths as $path) {
                if (file_exists($path)) {
                    $credentialsFilePath = $path;
                    Log::debug('Firebase 자격 증명 파일 발견', [
                        'path' => $credentialsFilePath,
                        'size' => filesize($credentialsFilePath)
                    ]);
                    break;
                }
            }
            
            if (!$credentialsFilePath) {
                Log::error('Firebase 자격 증명 파일을 찾을 수 없습니다', [
                    'checked_paths' => $possiblePaths
                ]);
                return '';
            }
            
            $scopeUrl = env('FIREBASE_SCOPE_MESSAGE_URL', 'https://www.googleapis.com/auth/firebase.messaging');
            
            $client = new GoogleClient();
            $client->setAuthConfig($credentialsFilePath);
            $client->addScope($scopeUrl);
            $response = $client->fetchAccessTokenWithAssertion();
            
            if (!isset($response['access_token'])) {
                Log::error('액세스 토큰 발급 실패', [
                    'response' => $response
                ]);
                return '';
            }
            
            Log::debug('Firebase 액세스 토큰 발급 성공', [
                'token_length' => strlen($response['access_token']),
                'expires_in' => $response['expires_in'] ?? 'unknown'
            ]);
            
            return $response['access_token'];
        } catch (\Exception $e) {
            Log::error('Firebase 액세스 토큰 획득 실패', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return '';
        }
    }
} 