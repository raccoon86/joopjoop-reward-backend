<?php
namespace App\Services\Fcm;

use Illuminate\Support\Facades\Log;
use Google\Client as GoogleClient;

class FcmService
{
    /**
     * @var string FCM API URL
     */
    protected string $apiUrl;

    /**
     * @var string Google 서비스 계정 자격 증명 파일 경로
     */
    protected string $credentialsPath;

    /**
     * @var string Firebase 메시징 스코프
     */
    protected string $scopeUrl;

    /**
     * @var int 기본 TTL (초)
     */
    protected int $ttl;

    /**
     * @var string|null 액세스 토큰
     */
    protected ?string $accessToken = null;

    /**
     * FcmService 생성자
     */
    public function __construct()
    {
        $this->apiUrl = config('fcm.api_url');
        $this->credentialsPath = config('fcm.server_key');
        $this->scopeUrl = config('fcm.messaging_scope');
        $this->ttl = config('fcm.ttl');
    }

    /**
     * 단일 디바이스에 알림 전송
     *
     * @param string $token 디바이스 토큰
     * @param string $title 알림 제목
     * @param string $body 알림 내용
     * @param array $data 추가 데이터
     * @param array $options 추가 옵션
     * @return array 응답 결과
     */
    public function sendToDevice(
        string $token,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        // 추가 데이터에 title과 message 추가 (iOS/Android 호환성)
        $data = array_merge($data, [
            'title' => $title,
            'message' => $body,
            'click_action' => $options['click_action'] ?? 'FLUTTER_NOTIFICATION_CLICK',
            'sound' => $options['sound'] ?? 'default',
            'vibrate' => $options['vibrate'] ?? '300',
            'priority' => 'high',
            'channel_id' => $options['channel_id'] ?? 'default',
        ]);

        // 모든 데이터 값을 문자열로 변환 (FCM 요구사항)
        foreach ($data as $key => $value) {
            if ($value !== null) {
                $data[$key] = (string)$value;
            }
        }

        // 프로젝트 ID 가져오기
        $projectId = $this->getProjectId();

        // FCM HTTP v1 API 포맷
        $messageData = [
            'token' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $data,
            'android' => [
                'priority' => 'high',
                'ttl' => $this->ttl . 's',
                'notification' => [
                    'sound' => 'default',
                    'click_action' => $options['click_action'] ?? 'FLUTTER_NOTIFICATION_CLICK',
                    'channel_id' => $options['channel_id'] ?? 'default',
                ],
            ],
            'apns' => [
                'headers' => [
                    'apns-priority' => '10',
                ],
                'payload' => [
                    'aps' => [
                        'alert' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'sound' => 'default',
                        'badge' => $options['badge'] ?? 1,
                    ],
                ],
            ],
        ];

        // 프로젝트 ID가 있으면 fcm_options 추가
        if ($projectId) {
            $messageData['fcm_options'] = [
                'analytics_label' => 'app_notification'
            ];
        }

        $message = [
            'message' => $messageData
        ];

        return $this->sendMessage($message);
    }

    /**
     * 여러 디바이스에 알림 전송
     *
     * @param array $tokens 디바이스 토큰 배열
     * @param string $title 알림 제목
     * @param string $body 알림 내용
     * @param array $data 추가 데이터
     * @param array $options 추가 옵션
     * @return array 응답 결과
     */
    public function sendToMultipleDevices(
        array $tokens,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        $results = [];
        $success = 0;
        $failure = 0;

        foreach ($tokens as $token) {
            $result = $this->sendToDevice($token, $title, $body, $data, $options);
            $results[] = $result;

            if ($result['success']) {
                $success++;
            } else {
                $failure++;
            }
        }

        return [
            'success' => $success > 0,
            'result' => [
                'multicast_id' => uniqid('multicast_'),
                'success' => $success,
                'failure' => $failure,
                'canonical_ids' => 0,
                'results' => $results,
            ],
        ];
    }

    /**
     * 특정 토픽을 구독한 모든 디바이스에 알림 전송
     *
     * @param string $topic 토픽 이름
     * @param string $title 알림 제목
     * @param string $body 알림 내용
     * @param array $data 추가 데이터
     * @param array $options 추가 옵션
     * @return array 응답 결과
     */
    public function sendToTopic(
        string $topic,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        if (empty($topic)) {
            return [
                'success' => false,
                'error' => '토픽이 비어있습니다.'
            ];
        }

        // 추가 데이터에 title과 message 추가 (iOS/Android 호환성)
        $data = array_merge($data, [
            'title' => $title,
            'message' => $body,
            'click_action' => $options['click_action'] ?? 'FLUTTER_NOTIFICATION_CLICK',
            'sound' => $options['sound'] ?? 'default',
            'vibrate' => $options['vibrate'] ?? '300',
            'priority' => 'high',
        ]);

        // 모든 데이터 값을 문자열로 변환 (FCM 요구사항)
        foreach ($data as $key => $value) {
            if ($value !== null) {
                $data[$key] = (string)$value;
            }
        }

        // 프로젝트 ID 가져오기
        $projectId = $this->getProjectId();

        // FCM HTTP v1 API 포맷
        $messageData = [
            'topic' => $topic,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $data,
            'android' => [
                'priority' => 'high',
                'ttl' => $this->ttl . 's',
                'notification' => [
                    'sound' => 'default',
                    'click_action' => $options['click_action'] ?? 'FLUTTER_NOTIFICATION_CLICK',
                ],
            ],
            'apns' => [
                'headers' => [
                    'apns-priority' => '10',
                ],
                'payload' => [
                    'aps' => [
                        'alert' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'sound' => 'default',
                        'badge' => $options['badge'] ?? 1,
                    ],
                ],
            ],
        ];

        // 프로젝트 ID가 있으면 fcm_options 추가
        if ($projectId) {
            $messageData['fcm_options'] = [
                'analytics_label' => 'topic_notification'
            ];
        }

        $message = [
            'message' => $messageData
        ];

        return $this->sendMessage($message);
    }

    /**
     * FCM 메시지 전송
     *
     * @param array $message 메시지 데이터
     * @return array 응답 결과
     */
    protected function sendMessage(array $message): array
    {
        try {
            $accessToken = $this->getAccessToken();

            if (empty($accessToken)) {
                Log::error('FCM 액세스 토큰이 비어있습니다');
                return [
                    'success' => false,
                    'error' => 'FCM 액세스 토큰 발급 실패',
                ];
            }

            $headers = [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json'
            ];

            // curl을 사용하여 요청
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $this->apiUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));

            $result = curl_exec($ch);
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errorMsg = curl_error($ch);
            curl_close($ch);


            if ($statusCode >= 200 && $statusCode < 300) {
                $resultData = json_decode($result, true);
                return [
                    'success' => true,
                    'result' => $resultData,
                ];
            } else {
                $resultData = json_decode($result, true);
                $errorMessage = '';
                $errorCode = '';

                if (isset($resultData['error']['message'])) {
                    $errorMessage = $resultData['error']['message'];
                    $errorCode = $resultData['error']['code'] ?? '';
                } else {
                    $errorMessage = $errorMsg ?: '알 수 없는 오류';
                    $errorCode = $statusCode;
                }

                return [
                    'success' => false,
                    'error' => $errorMessage,
                    'error_code' => $errorCode,
                    'status_code' => $statusCode,
                    'response' => $resultData,
                ];
            }
        } catch (\Exception $e) {
            Log::error('FCM 메시지 전송 실패', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
            ];
        }
    }

    /**
     * Firebase 액세스 토큰 가져오기
     *
     * @return string 액세스 토큰
     */
    protected function getAccessToken(): string
    {
        // 이미 토큰이 있으면 사용
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            // 서비스 계정 파일 경로 확인
            $filepath = $this->resolveCredentialsPath();

            if (empty($filepath) || !file_exists($filepath)) {
                Log::error('서비스 계정 파일을 찾을 수 없습니다', [
                    'filepath' => $filepath
                ]);
                return '';
            }

            // Google Client 초기화
            $client = new GoogleClient();
            $client->setAuthConfig($filepath);
            $client->addScope($this->scopeUrl);

            // 토큰 발급
            $response = $client->fetchAccessTokenWithAssertion();

            if (!isset($response['access_token'])) {
                Log::error('액세스 토큰이 응답에 없습니다', [
                    'response' => $response
                ]);
                return '';
            }

            $this->accessToken = $response['access_token'];

            return $this->accessToken;
        } catch (\Exception $e) {
            Log::error('Firebase 액세스 토큰 획득 실패', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return '';
        }
    }

    /**
     * 자격 증명 파일 경로 확인
     *
     * @return string
     */
    protected function resolveCredentialsPath(): string
    {
        // 상대 경로, 절대 경로, 공개 디렉토리 경로 모두 체크
        $paths = [
            $this->credentialsPath, // 원래 설정된 경로
            base_path($this->credentialsPath), // 프로젝트 루트 기준
            public_path($this->credentialsPath), // 공개 디렉토리 기준
            storage_path('app/public/credentials/joopjoop-firebase.json'),  // storage/app/public 경로
            storage_path('credentials/joopjoop-firebase.json'),  // storage 경로
            base_path('storage/credentials/joopjoop-firebase.json'),  // 기본 storage 경로
        ];

        foreach ($paths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        Log::warning('서비스 계정 파일을 찾을 수 없음', [
            'checked_paths' => $paths
        ]);

        return '';
    }

    /**
     * 프로젝트 ID 가져오기
     *
     * @return string|null 프로젝트 ID
     */
    protected function getProjectId(): ?string
    {
        try {
            $credentialsPath = $this->resolveCredentialsPath();

            if (empty($credentialsPath) || !file_exists($credentialsPath)) {
                return null;
            }

            $jsonContents = file_get_contents($credentialsPath);
            $credentials = json_decode($jsonContents, true);

            if (isset($credentials['project_id'])) {
                return $credentials['project_id'];
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Firebase 프로젝트 ID 가져오기 실패', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }
}
