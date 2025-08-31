<?php

namespace App\Services\Voucher;

use App\Http\Responses\ApiResponse;
use App\Models\Currency;
use App\Models\User;
use App\Models\Voucher;
use App\Repositories\Voucher\VoucherRepository;
use App\Services\Currency\CurrencyService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use function App\Services\env;
use function App\Services\now;

class VoucherService
{
    protected VoucherRepository $voucherRepository;
    protected CurrencyService $currencyService;
    public function __construct(
        VoucherRepository $voucherRepository,
        CurrencyService $currencyService
    ) {
        $this->voucherRepository = $voucherRepository;
        $this->currencyService = $currencyService;
    }
    public function purchaseVoucher(User $user, int $voucherId, int $value, string $voucherCode): bool
    {
        try {
            $result = DB::transaction(function () use ($user, $voucherId, $value, $voucherCode) {
                // 사용자의 포인트 확인
                $currency = Currency::where('user_id', $user->id)->firstOrFail();

                if ($currency->points < $value) {
                    throw new \Exception('포인트가 부족합니다.');
                }

                // 주문번호 생성 및 API 호출
                $orderNumber = $this->createOrderNumber();
                $phoneNumber = $user->phone_number;

                $apiResult = $this->purchaseVoucherWithApi($voucherCode, $orderNumber, $phoneNumber);

                \Log::info('기프티쇼 상품권 구매 결과', ['result' => $apiResult]);

                if ($apiResult['status'] === 'success') {
                    // 구매 성공 시 사용자 바우처 생성
                    $this->voucherRepository->createUserVoucher(
                        $user->id,
                        $voucherId,
                        $value,
                        'purchased',
                        $voucherCode,
                        $orderNumber,
                        $apiResult['result']['couponImages'] ?? ""
                    );

                    // 포인트 차감
                    $this->currencyService->usePoints($user, $value, '상품권 구매');
                    return true;
                } else {
                    // API 호출 실패 시 로그 기록 후 false 반환
                    \Log::warning('상품권 구매 API 호출 실패', [
                        'error' => $apiResult['error'] ?? '알 수 없는 오류',
                        'user_id' => $user->id,
                        'voucher_id' => $voucherId
                    ]);
                    return false;
                }
            });

            return $result;
        } catch (\Exception $e) {
            \Log::error('상품권 구매 실패', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
                'voucher_id' => $voucherId
            ]);
            return false;
        }
    }

    public function findAll(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return $this->voucherRepository->findAll()->paginate($perPage, ['*'], 'page', $page);
    }

    public function findAllActive(int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        return $this->voucherRepository->findAllActive()->paginate($perPage, ['*'], 'page', $page);
    }

    public function getActiveVouchers(int $limit = 10): Collection
    {
        return $this->voucherRepository->findActiveVouchers($limit);
    }

    public function listVoucherValues(int $voucherId): JsonResponse
    {
        $voucherValues = $this->voucherRepository->findVoucherValues($voucherId);

        return ApiResponse::success($voucherValues);
    }

    public function getVoucherById(int $voucherId): Voucher
    {
        return $this->voucherRepository->findById($voucherId);
    }
    /**
     * 고유한 주문 번호를 생성합니다.
     *
     * @param User $user 사용자 정보
     * @param int $voucherId 바우처 ID
     * @param string $voucherCode 바우처 코드
     * @return string 생성된 주문 번호
     */
    public function createOrderNumber(): string
    {
        // 고유한 주문 번호 생성 (현재 시간 + 랜덤 문자열 조합)
        $orderNumber = 'JOOP-' . now()->format('YmdHis');

        // 주문 번호 중복 확인
        while ($this->voucherRepository->orderNumberExists($orderNumber)) {
            $orderNumber = 'JOOP-' . now()->format('YmdHis');
        }

        return $orderNumber;
    }

    public function checkVoucherWithApi(?string $orderNumber): array
    {
        try {
            // 기프티쇼 API 환경 변수 설정
            $apiCode = env('GIFT_API_COUPON_STATS_CODE');
            $authCode = env('GIFT_API_AUTH_CODE');
            $authToken = env('GIFT_API_AUTH_TOKEN');

                // API 요청 파라미터 구성
                $postParams = [
                    'api_code' => $apiCode,
                    'custom_auth_code' => $authCode,
                    'custom_auth_token' => $authToken,
                    'dev_yn' => 'N',
                    'tr_id' => $orderNumber ?? "",
                ];

                $postData = http_build_query($postParams);

                // cURL 요청 설정
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, 'https://bizapi.giftishow.com/bizApi/coupons');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/x-www-form-urlencoded',
                    'Content-Length: ' . strlen($postData),
                    'Accept: application/json'
                ]);

                // cURL 요청 실행 및 결과 확인
                $response = curl_exec($ch);
                $error = curl_error($ch);
                curl_close($ch);

                // cURL 오류 처리
                if ($error) {
                    return [
                        'status' => 'error',
                        'result' => null,
                        'error' => $error
                    ];
                }

                // API 응답 처리
                $data = json_decode($response, true);

                // 성공 응답 처리
                if (isset($data['code']) && $data['code'] === '0000') {
                    $pinStatusCd = '';
                    $pinStatusNm = '';

                    if (isset($data['result']) && is_array($data['result']) && !empty($data['result'])) {
                        if (isset($data['result'][0]['couponInfoList']) && is_array($data['result'][0]['couponInfoList']) && !empty($data['result'][0]['couponInfoList'])) {
                            $pinStatusCd = $data['result'][0]['couponInfoList'][0]['pinStatusCd'] ?? '';
                            $pinStatusNm = $data['result'][0]['couponInfoList'][0]['pinStatusNm'] ?? '';
                        }
                    }

                    return [
                        'status' => 'success',
                        'result' => [
                            'pinStatusCd' => $pinStatusCd,
                            'pinStatusNm' => $pinStatusNm
                        ],
                        'error' => null
                    ];
                } else {
                    // 오류 응답 처리
                    return [
                        'status' => 'error',
                        'result' => null,
                        'error' => $data['message'] ?? '알 수 없는 오류'
                    ];
                }
            } catch (\Exception $e) {
                // 예외 처리 및 로깅
                \Log::error('기프티쇼 상품권 구매 오류', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);

                return [
                    'status' => 'error',
                    'result' => null,
                    'error' => $e->getMessage()
                ];
            }
    }

    public function purchaseVoucherWithApi(string $voucherCode, string $orderNumber, string $phoneNumber): array
    {

        $isSuccess = $this->getBizMoney();
        if (!$isSuccess) {
            return [
                'status' => 'error',
                'result' => null,
                'error' => '머니가 부족합니다.'
            ];
        }
        // 기프티쇼 API 환경 변수 설정
        $apiCode = env('GIFT_API_SEND_CODE');
        $authCode = env('GIFT_API_AUTH_CODE');
        $authToken = env('GIFT_API_AUTH_TOKEN');
        $apiId = env('GIFT_API_ID');
        $apiCallback = env('GIFT_API_CALLBACK');

        try {
            // API 요청 파라미터 구성
            $postParams = [
                'api_code' => $apiCode,
                'custom_auth_code' => $authCode,
                'custom_auth_token' => $authToken,
                'dev_yn' => 'N',
                'goods_code' => $voucherCode,
                'callback_no' => $apiCallback,
                'phone_no' => $phoneNumber,
                'tr_id' => $orderNumber,
                'user_id' => $apiId,
                'gubun' => 'I',
                'order_no' => $orderNumber,
                'mms_msg' => "[줍줍] 상품권 구매 완료",
                'mms_title' => "[줍줍] 상품권 구매 완료"
            ];

            // 디버깅: API 요청 파라미터 로깅
            \Log::debug('기프티쇼 API 요청 파라미터', $postParams);

            $postData = http_build_query($postParams);

            // cURL 요청 설정
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://bizapi.giftishow.com/bizApi/send');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded',
                'Content-Length: ' . strlen($postData),
                'Accept: application/json'
            ]);

            // 디버깅: cURL 요청 시작 로깅
            \Log::debug('기프티쇼 API cURL 요청 시작');

            // cURL 요청 실행 및 결과 확인
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);

            // 디버깅: cURL 응답 로깅
            \Log::debug('기프티쇼 API cURL 응답', [
                'httpCode' => $httpCode,
                'response' => $response,
                'error' => $error
            ]);

            curl_close($ch);

            // cURL 오류 처리
            if ($error) {
                \Log::error('기프티쇼 API cURL 오류', ['error' => $error]);
                return [
                    'status' => 'error',
                    'result' => null,
                    'error' => $error
                ];
            }

            // API 응답 처리
            $data = json_decode($response, true);

            // 디버깅: 응답 데이터 로깅
            \Log::debug('기프티쇼 API 응답 데이터', ['data' => $data]);

            // 성공 응답 처리
            if (isset($data['code']) && $data['code'] === '0000') {
                $couponStatus = $data['result']['message'] ?? '';
                $couponImages = $data['result']['result']['couponImgUrl'] ?? '';

                // 디버깅: 성공 응답 로깅
                \Log::info('기프티쇼 API 호출 성공', [
                    'couponStatus' => $couponStatus,
                    'couponImages' => $couponImages
                ]);

                return [
                    'status' => 'success',
                    'result' => [
                        'couponStatus' => $couponStatus,
                        'couponImages' => $couponImages
                    ],
                    'error' => null
                ];
            } else {
                // 디버깅: 오류 응답 로깅
                \Log::warning('기프티쇼 API 오류 응답', [
                    'code' => $data['code'] ?? 'unknown',
                    'message' => $data['message'] ?? '알 수 없는 오류'
                ]);

                // 오류 응답 처리
                return [
                    'status' => 'error',
                    'result' => null,
                    'error' => '머니가 부족합니다.'
                ];
            }
        } catch (\Exception $e) {
            // 예외 처리 및 로깅
            \Log::error('기프티쇼 상품권 구매 오류', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'status' => 'error',
                'result' => null,
                'error' => $e->getMessage()
            ];
        }
    }

    public function getBizMoney($maxBalance = 30000): bool
    {
        try {
            $apiCode = '0301';
            $authCode = env('GIFT_API_AUTH_CODE');
            $authToken = env('GIFT_API_AUTH_TOKEN');

            // API 요청 파라미터 구성
            $postParams = [
                'api_code' => $apiCode,
                'custom_auth_code' => $authCode,
                'custom_auth_token' => $authToken,
                'dev_yn' => 'N',
                'user_id' => 'kangdan91mk@naver.com'
            ];

            $postData = http_build_query($postParams);

            // cURL 요청 설정
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://bizapi.giftishow.com/bizApi/bizmoney');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded',
                'Content-Length: ' . strlen($postData),
                'Accept: application/json'
            ]);

            $response = curl_exec($ch);
            $error = curl_error($ch);
            curl_close($ch);

            // cURL 오류 처리
            if ($error) {
                \Log::error('기프티쇼 BizMoney API cURL 오류', ['error' => $error]);
                return false;
            }

            // API 응답 처리
            $data = json_decode($response, true);

            if (isset($data['code']) && $data['code'] === '0000') {
                $balance = (int) $data['result']['balance'];

                \Log::info('기프티쇼 BizMoney 조회 성공', ['balance' => $balance]);

                if ($balance <= $maxBalance) {
                    $this->sendDiscordNotification($balance);
                    return false;
                }
                return true;

            } else {
                $errorMessage = $data['message'] ?? '알 수 없는 오류';
                \Log::warning('기프티쇼 BizMoney API 오류 응답', [
                    'code' => $data['code'] ?? 'unknown',
                    'message' => $errorMessage
                ]);
                return false;
            }
        } catch (\Exception $e) {
            // 예외 처리 및 로깅
            \Log::error('기프티쇼 BizMoney 조회 오류', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * 디스코드로 잔액 부족 알림을 전송합니다.
     *
     * @param int $balance 현재 잔액
     * @return void
     */
    private function sendDiscordNotification(int $balance): void
    {
        try {
            $webhookUrl = env('DISCORD_WEBHOOK_BIZMONEY_URL');

            if (!$webhookUrl) {
                \Log::warning('디스코드 웹훅 URL이 설정되지 않았습니다.');
                return;
            }

            $totalPoints= $this->currencyService->getHighPointUsersTotal();
            $message = [
                'content' => null,
                'embeds' => [
                    [
                        'title' => '🚨 기프티쇼 잔액 부족 알림',
                        'description' => "**현재 잔액:** " . number_format($balance) . "원\n\n**교환 가능한 상품권 잔액:** " . number_format($totalPoints) . "원",
                        'color' => hexdec('ff0000'), // 빨간색
                        'timestamp' => now()->toISOString(),
                        'footer' => [
                            'text' => '줍줍 시스템 알림'
                        ],
                    ]
                ]
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $webhookUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($error || $httpCode >= 400) {
                \Log::error('디스코드 알림 전송 실패', [
                    'error' => $error,
                    'httpCode' => $httpCode,
                    'response' => $response
                ]);
            } else {
                \Log::info('디스코드 잔액 부족 알림 전송 성공', ['balance' => $balance]);
            }
        } catch (\Exception $e) {
            \Log::error('디스코드 알림 전송 중 예외 발생', [
                'error' => $e->getMessage(),
                'balance' => $balance
            ]);
        }
    }
}
