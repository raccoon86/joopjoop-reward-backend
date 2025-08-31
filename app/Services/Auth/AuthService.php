<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Repositories\User\WithdrawUserRepository;
use App\Repositories\UserRepository;
use App\Services\Discord\DiscordService;
use App\Services\Invitation\InvitationService;
use App\Services\User\LunarCalendarService;
use App\Utils\BirthZodiac;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;
use function App\Services\auth;
use function App\Services\config;
use function App\Services\env;
use function App\Services\info;
use function App\Services\now;
use function App\Services\request;

class AuthService
{
    protected UserRepository $userRepository;
    protected WithdrawUserRepository $withdrawUserRepository;
    protected LunarCalendarService $lunarCalendarService;
    protected InvitationService $invitationService;
    protected DiscordService $discordService;

    public function __construct(
        UserRepository $userRepository,
        WithdrawUserRepository $withdrawUserRepository,
        LunarCalendarService $lunarCalendarService,
        InvitationService $invitationService,
        DiscordService $discordService
    ) {
        $this->userRepository = $userRepository;
        $this->withdrawUserRepository = $withdrawUserRepository;
        $this->lunarCalendarService = $lunarCalendarService;
        $this->invitationService = $invitationService;
        $this->discordService = $discordService;
    }

    /**
     * 본인 인증 처리
     */
    public function certification(Request $request)
    {
        \Log::debug('본인 인증 요청 시작', ['request' => $request->all()]);
        $verificationId = $request->verification;
        $isEmail = $request->is_email ?? true;
        $portoneSecret = env('PORTONE_SECRET');

        $verificationResponse = Http::withHeaders([
            'Authorization' => "PortOne {$portoneSecret}"
        ])->get("https://api.portone.io/identity-verifications/{$verificationId}");

        if(!$verificationResponse->successful()) {
            \Log::error('본인 인증 실패', ['response_status' => $verificationResponse->body()]);
            return ['success' => false, 'message' => '본인 인증에 실패했습니다.'];
        }

        $verificationData = json_decode($verificationResponse->body(), true);
        $userInfo = $this->extractUserInfoFromVerification($verificationData);

        if($isEmail) {
            // 이메일 가입 인증 과정
            return $this->processEmailCertification($userInfo);
        } else {
            // 소셜 가입 인증 과정
            return $this->processSocialCertification($request, $userInfo);
        }
    }

    /**
     * 인증 데이터에서 사용자 정보 추출
     */
    private function extractUserInfoFromVerification(array $verificationData): array
    {
        return [
            'name' => $verificationData['verifiedCustomer']['name'] ?? "홍길동",
            'birth_date' => $verificationData['verifiedCustomer']['birthDate'] ?? "20201010",
            'phone_token' => $verificationData['verifiedCustomer']['di'] ?? "",
            'phone_number' => $verificationData['verifiedCustomer']['phoneNumber'] ?? "01033335555",
            'gender' => strtolower($verificationData['verifiedCustomer']['gender'] ?? "male"),
        ];
    }

    /**
     * 이메일 가입 인증 처리
     */
    private function processEmailCertification(array $userInfo): array
    {
        // 중복 토큰 확인
        if($this->userRepository->countByPhoneToken($userInfo['phone_token']) > 3) {
            return ['success' => false, 'message' => "이미 본인인증한 계정이 있습니다."];
        }

        // 탈퇴한 회원 확인
        $deletedUser = $this->withdrawUserRepository->findByPhoneNumber($userInfo['phone_number']);
        if ($deletedUser) {
            $thirtyDaysAgo = now()->subDays(30);
            if ($deletedUser->date >= $thirtyDaysAgo) {
                \Log::warning('최근 30일 이내에 탈퇴한 회원', ['phone_number' => $userInfo['phone_number'], 'deleted_at' => $deletedUser->date]);
                return ['success' => false, 'message' => "최근 30일 이내에 탈퇴한 회원입니다. 30일 이후에 다시 가입해주세요."];
            }
        }

        // 이미 가입된 번호 확인
        if ($this->userRepository->existsByPhoneNumber($userInfo['phone_number'])) {
            \Log::warning('이미 본인인증한 계정 존재', ['phone_number' => $userInfo['phone_number']]);
            return ['success' => false, 'message' => "이미 본인인증한 계정이 있습니다."];
        }

        return [
            'success' => true,
            'data' => [
                'provider' => 'email',
                'name' => $userInfo['name'],
                'birth_date' => $userInfo['birth_date'],
                'phone_number' => $userInfo['phone_number'],
                'phone_token' => $userInfo['phone_token'],
                'gender' => $userInfo['gender']
            ]
        ];
    }

    /**
     * 소셜 가입 인증 처리
     */
    private function processSocialCertification(Request $request, array $userInfo): array
    {
        $user = request()->attributes->get('user');
        $birthInfo = $this->lunarCalendarService->getBirthInfo($userInfo['birth_date']);
        $lunarBirthDate = $birthInfo['lunar_date'];
        $isLeapMonth = $birthInfo['is_leap_month'];

        if(!$user instanceof User) {
            return ['success' => false, 'message' => '유저 정보가 없습니다.'];
        }

        if ($this->userRepository->existsByPhoneNumber($userInfo['phone_number'])) {
            \Log::warning('이미 본인인증한 계정 존재', ['phone_number' => $userInfo['phone_number']]);
            return ['success' => false, 'message' => "이미 본인인증한 계정이 있습니다."];
        }

        $userData = [
            'name' => $userInfo['name'],
            'birth_date' => str_replace(['-', ' '], '', $userInfo['birth_date']),
            'phone_number' => $userInfo['phone_number'],
            'phone_token' => $userInfo['phone_token'],
            'is_phone_verified' => true,
            'gender' => $userInfo['gender'],
            'profile_photo_url' => BirthZodiac::getAnimalZodiac($lunarBirthDate),
            'is_marketing_agreed' => $request->is_marketing_agreed ?? false,
            'lunar_birth_date' => $lunarBirthDate,
            'is_leap_month' => $isLeapMonth,
        ];

        $this->userRepository->update($user->id, $userData);

        return [
            'success' => true,
            'data' => [
                'provider' => $user->provider,
                'name' => $userInfo['name'],
                'birth_date' => $userInfo['birth_date'],
                'phone_number' => $userInfo['phone_number'],
                'phone_token' => $userInfo['phone_token'],
            ]
        ];
    }

    /**
     * 사용자 등록 처리
     */
    public function register(array $data)
    {
        $birthDate = $data['birth_date'];
        $birthInfo = $this->lunarCalendarService->getBirthInfo($birthDate);
        \Log::debug('회원가입 요청 시작', ['birthDate' => $birthDate, 'birthInfo' => $birthInfo]);

        $lunarBirthDate = $birthInfo['lunar_date'];
        $isLeapMonth = $birthInfo['is_leap_month'];

        try {
            \DB::beginTransaction();

            $userData = [
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'name' => $data['name'],
                'nickname' => $data['nickname'],
                'phone_number' => $data['phone_number'] ?? null,
                'phone_token' => $data['phone_token'] ?? null,
                'is_phone_verified' => $data['phone_token'] ? true : false,
                'profile_photo_url' => BirthZodiac::getAnimalZodiac($lunarBirthDate),
                'gender' => $data['gender'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'lunar_birth_date' => $lunarBirthDate,
                'is_leap_month' => $isLeapMonth,
                'is_marketing_agreed' => $data['is_marketing_agreed'] ?? false,
                'referral_code' => $this->generateUniqueReferralCode(),
                'is_active' => true,
                'last_login_at' => now()
            ];

            $user = $this->userRepository->create($userData);

            // 유저의 커런시 생성
            $user->currency()->create();

            // 초대 코드 처리
            $inviter = null;
            if (!empty($data['referral_code'])) {
                $inviter = $this->invitationService->handleInvitation($data['referral_code'], $user);

                if (!$inviter) {
                    \DB::rollBack();
                    return ['success' => false, 'message' => '유효하지 않은 초대 코드입니다.'];
                }
            }

            $token = JWTAuth::fromUser($user);
            $refreshToken = JWTAuth::fromUser($user, ['exp' => now()->addDays(30)->timestamp]);
            \Log::debug('JWT 토큰 생성 완료');

            // Discord 웹훅 알림 전송
            $this->discordService->sendSignupNotification($user, $inviter);
            \Log::debug('Discord 웹훅 알림 전송 완료');

            \DB::commit();

            \Log::debug('회원가입 성공', ['user_id' => $user->id]);
            return [
                'success' => true,
                'user' => $user,
                'token' => $token,
                'refreshToken' => $refreshToken,
                'user_id' => $user->id
            ];
        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('회원가입 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return ['success' => false, 'message' => '회원가입 중 오류가 발생했습니다.'];
        }
    }

    /**
     * 로그인 처리
     */
    public function login(array $credentials)
    {
        // auth()->attempt() 메서드는 사용자 인증을 시도하고 성공 시 JWT 토큰을 반환합니다.
        // 이 코드는 인증 시도 결과를 $token 변수에 할당한 후, 그 결과가 false인지 확인합니다.
        // !$token은 $token이 false, null, 빈 문자열 등 falsy 값일 때 true가 됩니다.
        // 즉, auth()->attempt()가 실패했을 때 조건문 내부가 실행됩니다.
        if (!$token = auth()->attempt($credentials)) {
            return ['success' => false, 'message' => '이메일 또는 비밀번호가 일치하지 않습니다.'];
        }

        $user = auth()->user();

        if (!$user->is_active) {
            return ['success' => false, 'message' => '회원 탈퇴 처리된 유저입니다.'];
        }

        if (!$user instanceof User) {
            return ['success' => false, 'message' => '사용자 정보를 찾을 수 없습니다.'];
        }

        $token = JWTAuth::fromUser($user);
        $refreshToken = JWTAuth::fromUser($user, ['exp' => now()->addDays(30)->timestamp]);

        return [
            'success' => true,
            'token' => $token,
            'refreshToken' => $refreshToken
        ];
    }

    /**
     * 회원 탈퇴 처리
     */
    public function withdraw(string $message)
    {
        \Log::info('회원 탈퇴 요청 시작', ['user_id' => auth()->id()]);

        try {
            $user = auth()->user();

            if (!$user instanceof User) {
                \Log::error('유저 정보를 찾을 수 없음');
                return ['success' => false, 'message' => '유저 정보를 찾을 수 없습니다.'];
            }

            $withdrawData = [
                'username' => "{$user->nickname}({$user->name})",
                'message' => $message,
                'total_point' => $user->currency->points ?? 0,
                'date' => now()->format('Y-m-d H:i:s'),
                'phone_number' => $user->phone_number,
                'provider' => $user->provider,
                'social_id' => $user->social_id,
                'social_email' => $user->social_email,
            ];

            $this->withdrawUserRepository->create($withdrawData);

            auth()->logout();
            $this->userRepository->delete($user->id);

            \Log::info('회원 탈퇴 성공', ['user_id' => $user->id]);
            return ['success' => true, 'message' => '회원 탈퇴가 완료되었습니다.'];
        } catch (\Exception $e) {
            \Log::error('회원 탈퇴 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return ['success' => false, 'message' => '회원 탈퇴 처리 중 오류가 발생했습니다.'];
        }
    }

    /**
     * 고유한 추천 코드 생성
     */
    private function generateUniqueReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while ($this->userRepository->existsByReferralCode($code));

        return $code;
    }

    /**
     * JWT 응답 생성
     */
    public function createTokenResponse($token, $refreshToken): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'refresh_token' => $refreshToken
        ];
    }

    /**
     * 토큰 갱신
     */
    public function refreshToken(string $refreshToken)
    {
        try {
            // 리프레시 토큰 검증
            try {
                $payload = JWTAuth::manager()->getJWTProvider()->decode($refreshToken);
            } catch (\Exception $e) {
                return ['success' => false, 'message' => '유효하지 않은 리프레시 토큰입니다.'];
            }

            if (!isset($payload['sub'])) {
                return ['success' => false, 'message' => '유효하지 않은 리프레시 토큰입니다.'];
            }

            // 사용자 조회
            $user = $this->userRepository->find($payload['sub']);
            if (!$user) {
                return ['success' => false, 'message' => '사용자를 찾을 수 없습니다.'];
            }

            // 새로운 토큰 발급
            $token = JWTAuth::fromUser($user);
            $newRefreshToken = JWTAuth::fromUser($user, ['exp' => now()->addDays(30)->timestamp]);

            return [
                'success' => true,
                'token' => $token,
                'refreshToken' => $newRefreshToken
            ];
        } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            return ['success' => false, 'message' => '리프레시 토큰이 만료되었습니다.'];
        } catch (\Exception $e) {
            info("토큰 재발급 오류", ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '토큰 재발급 중 오류가 발생했습니다.'];
        }
    }

    /**
     * 초대 코드 사용
     */
    public function useReferralCode(string $referralCode)
    {
        $user = auth()->user();

        if (!$user instanceof User) {
            \Log::error('인증된 사용자가 없음');
            return ['success' => false, 'message' => '인증된 사용자가 없습니다.'];
        }

        // 이미 초대 코드를 사용했는지 확인
        if ($user->is_referral_used) {
            \Log::warning('이미 초대 코드를 사용함', ['user_id' => $user->id]);
            return ['success' => false, 'message' => '이미 초대 코드를 사용했습니다.'];
        }

        if ($user->referral_code === $referralCode) {
            \Log::warning('초대 코드가 자기 자신임', ['user_id' => $user->id]);
            return ['success' => false, 'message' => '사용 할 수 없는 초대코드입니다.'];
        }

        try {
            \DB::beginTransaction();

            $inviter = $this->invitationService->handleInvitation($referralCode, $user);

            if (!$inviter) {
                \DB::rollBack();
                \Log::warning('유효하지 않은 초대 코드', ['referral_code' => $referralCode]);
                return ['success' => false, 'message' => '유효하지 않은 초대 코드입니다.'];
            }

            // 사용자의 is_referral_used 업데이트
            $this->userRepository->update($user->id, ['is_referral_used' => true]);

            // Discord 웹훅 알림 전송
            $this->discordService->sendSignupNotification($user, $inviter, true);

            \DB::commit();

            \Log::debug('초대 코드 사용 성공', [
                'user_id' => $user->id,
                'inviter_id' => $inviter->id,
                'referral_code' => $referralCode
            ]);

            return ['success' => true, 'message' => '초대 코드가 성공적으로 적용되었습니다.'];

        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('초대 코드 사용 실패', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return ['success' => false, 'message' => '초대 코드 처리 중 오류가 발생했습니다.'];
        }
    }
}
