<?php

namespace App\Exceptions;

use App\Services\Discord\DiscordWebhookService;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (TokenInvalidException $e) {
            return response()->json(['message' => '유효하지 않은 토큰입니다.'], 401);
        });

        $this->renderable(function (TokenExpiredException $e) {
            return response()->json(['message' => '만료된 토큰입니다.'], 401);
        });

        $this->renderable(function (JWTException $e) {
            return response()->json(['message' => '토큰이 없습니다.'], 401);
        });

        $this->reportable(function (\Throwable $e) {
            Log::info('에러 핸들러 reportable 호출됨', [
                'exception' => get_class($e),
                'message' => $e->getMessage()
            ]);

            if ($this->shouldReport($e)) {
                Log::error('에러 발생', [
                    'exception' => get_class($e),
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);

                // 서버 에러인지 확인
                $isServerError = $this->isServerError($e);
                Log::info('서버 에러 여부', ['isServerError' => $isServerError]);

                if ($isServerError) {
                    Log::error('서버 에러(500) 발생 - Discord 웹훅 전송 시도');
                    $this->sendToDiscord($e);
                } else {
                    // 테스트를 위해 모든 에러에 대해 Discord로 메시지 전송
                    Log::info('테스트를 위해 모든 에러에 대해 Discord 웹훅 전송 시도');
                    $this->sendToDiscord($e);
                }
            } else {
                Log::info('shouldReport가 false를 반환하여 에러 보고 건너뜀');
            }
        });
    }

    private function isServerError(\Throwable $e): bool
    {
        $statusCode = 500;

        if (method_exists($e, 'getStatusCode')) {
            $statusCode = $e->getStatusCode();
            Log::info('예외에서 상태 코드 가져옴', ['statusCode' => $statusCode]);
        } elseif ($e instanceof \Illuminate\Validation\ValidationException) {
            $statusCode = 422;
            Log::info('ValidationException 감지', ['statusCode' => $statusCode]);
        } elseif ($e instanceof \Illuminate\Auth\AuthenticationException) {
            $statusCode = 401;
            Log::info('AuthenticationException 감지', ['statusCode' => $statusCode]);
        } elseif ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
            $statusCode = 403;
            Log::info('AuthorizationException 감지', ['statusCode' => $statusCode]);
        } elseif ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
            $statusCode = $e->getStatusCode();
            Log::info('HttpException 감지', ['statusCode' => $statusCode]);
        } else {
            Log::info('기본 상태 코드 사용', ['statusCode' => $statusCode]);
        }

        $result = $statusCode >= 500;
        Log::info('서버 에러 판단 결과', ['result' => $result, 'statusCode' => $statusCode]);
        return $result;
    }

    private function sendToDiscord(\Throwable $e): void
    {
        try {
            Log::info('Discord 웹훅 전송 시작', [
                'exception' => get_class($e),
                'message' => $e->getMessage()
            ]);

            // 서비스 컨테이너에서 DiscordWebhookService 인스턴스 가져오기
            try {
                // 서비스 컨테이너에서 인스턴스 가져오기
                $discordService = app(DiscordWebhookService::class);
                Log::info('DiscordWebhookService 인스턴스 획득 성공');
            } catch (\Throwable $serviceError) {
                Log::error('DiscordWebhookService 인스턴스 획득 실패', [
                    'error' => $serviceError->getMessage(),
                    'file' => $serviceError->getFile(),
                    'line' => $serviceError->getLine()
                ]);

                // 실패 시 직접 인스턴스 생성 시도
                try {
                    Log::info('DiscordWebhookService 직접 인스턴스 생성 시도');
                    $discordService = new DiscordWebhookService();
                    Log::info('DiscordWebhookService 직접 인스턴스 생성 성공');
                } catch (\Throwable $createError) {
                    Log::error('DiscordWebhookService 직접 인스턴스 생성 실패', [
                        'error' => $createError->getMessage(),
                        'file' => $createError->getFile(),
                        'line' => $createError->getLine()
                    ]);
                    throw $createError;
                }
            }

            $requestData = request()->all();

            // 비밀번호 등 민감한 정보 마스킹
            if (isset($requestData['password'])) {
                $requestData['password'] = '******';
            }
            if (isset($requestData['current_password'])) {
                $requestData['current_password'] = '******';
            }
            if (isset($requestData['password_confirmation'])) {
                $requestData['password_confirmation'] = '******';
            }

            Log::info('Discord 웹훅 메시지 전송 시도 직전');
            $result = $discordService->sendErrorMessage($e, [
                'Request Data' => $requestData,
                'Headers' => request()->headers->all(),
                'Session' => session()->all(),
            ]);

            Log::info('Discord 웹훅 전송 완료', ['success' => $result]);
        } catch (\Throwable $discordError) {
            Log::error('Discord 웹훅 전송 실패', [
                'error' => $discordError->getMessage(),
                'file' => $discordError->getFile(),
                'line' => $discordError->getLine(),
                'trace' => $discordError->getTraceAsString(),
                'original_error' => $e->getMessage()
            ]);
        }
    }
}
