<?php

declare(strict_types=1);

namespace App\Services\Discord;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use function App\Services\app;
use function App\Services\auth;
use function App\Services\env;
use function App\Services\now;
use function App\Services\request;

class DiscordWebhookService
{
    private string $webhookUrl;

    public function __construct()
    {
        Log::info('DiscordWebhookService 초기화');
        $this->webhookUrl = env('DISCORD_WEBHOOK_URL', 'https://discord.com/api/webhooks/1350691724514824303/5eUdFa36WjVFRSqaA7gMJjZ9ttH9_DtrP_n__RwHTvMungV9CbiuROoLB0aXO-ggOKE-');
        Log::info('Discord 웹훅 URL 설정 완료', ['url' => $this->webhookUrl]);
    }

    /**
     * Discord 웹훅으로 에러 메시지 전송
     *
     * @param \Throwable $exception 발생한 예외
     * @param array $additionalData 추가 데이터
     * @return bool 전송 성공 여부
     */
    public function sendErrorMessage(\Throwable $exception, array $additionalData = []): bool
    {
        Log::info('DiscordWebhookService::sendErrorMessage 메서드 호출됨', [
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'webhook_url' => $this->webhookUrl
        ]);

        try {
            $request = request();
            $user = auth()->user();

            Log::info('Discord 웹훅 메시지 준비 시작', [
                'exception' => get_class($exception),
                'message' => $exception->getMessage()
            ]);

            $data = [
                'embeds' => [
                    [
                        'title' => '🚨 500 에러 발생',
                        'color' => 15158332, // 빨간색
                        'fields' => [
                            [
                                'name' => '에러 메시지',
                                'value' => $exception->getMessage() ?: '(빈 에러 메시지)',
                                'inline' => false
                            ],
                            [
                                'name' => '에러 타입',
                                'value' => get_class($exception),
                                'inline' => false
                            ],
                            [
                                'name' => '에러 위치',
                                'value' => $exception->getFile() . ':' . $exception->getLine(),
                                'inline' => false
                            ],
                            [
                                'name' => 'URL',
                                'value' => $request->fullUrl(),
                                'inline' => true
                            ],
                            [
                                'name' => '메소드',
                                'value' => $request->method(),
                                'inline' => true
                            ],
                            [
                                'name' => 'IP 주소',
                                'value' => $request->ip(),
                                'inline' => true
                            ],
                            [
                                'name' => '사용자 ID',
                                'value' => $user ? $user->id : '비로그인 사용자',
                                'inline' => true
                            ],
                            [
                                'name' => '환경',
                                'value' => app()->environment(),
                                'inline' => true
                            ]
                        ],
                        'timestamp' => now()->toIso8601String()
                    ]
                ]
            ];

            // 추가 데이터가 있으면 필드에 추가
            if (!empty($additionalData)) {
                foreach ($additionalData as $key => $value) {
                    $valueStr = '';
                    if (is_array($value) || is_object($value)) {
                        $valueStr = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                        if (strlen($valueStr) > 1000) {
                            $valueStr = substr($valueStr, 0, 997) . '...';
                        }
                    } else {
                        $valueStr = (string)$value;
                    }

                    $data['embeds'][0]['fields'][] = [
                        'name' => $key,
                        'value' => $valueStr ?: '(빈 값)',
                        'inline' => false
                    ];
                }
            }

            // 스택 트레이스 추가 (최대 1000자)
            $stackTrace = $exception->getTraceAsString();
            if (strlen($stackTrace) > 1000) {
                $stackTrace = substr($stackTrace, 0, 997) . '...';
            }

            $data['embeds'][0]['fields'][] = [
                'name' => '스택 트레이스',
                'value' => '```' . $stackTrace . '```',
                'inline' => false
            ];

            Log::info('Discord 웹훅 전송 시도', [
                'webhook_url' => $this->webhookUrl,
                'data_size' => strlen(json_encode($data))
            ]);

            $response = Http::timeout(5)->post($this->webhookUrl, $data);

            Log::info('Discord 웹훅 응답', [
                'status' => $response->status(),
                'body' => $response->body(),
                'successful' => $response->successful()
            ]);

            return $response->successful();
        } catch (\Throwable $e) {
            // 웹훅 전송 중 에러가 발생해도 애플리케이션에 영향을 주지 않도록 함
            Log::error('Discord 웹훅 전송 실패', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }
}
