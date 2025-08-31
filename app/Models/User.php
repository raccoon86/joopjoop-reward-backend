<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /**
     * 사용할 트레이트 목록
     *
     * @use HasFactory<\Database\Factories\UserFactory>
     */
    use HasFactory, Notifiable;

    const PROVIDER_EMAIL = 'email';
    const PROVIDER_KAKAO = 'kakao';
    const PROVIDER_GOOGLE = 'google';
    const PROVIDER_APPLE = 'apple';

    // 사용자 역할 상수
    const ROLE_USER = 'user';
    const ROLE_ADMIN = 'admin';

    /**
     * 대량 할당 가능한 속성들
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'nickname',
        'email',
        'phone_number',
        'is_phone_verified',
        'gender',
        'birth_date',
        'lunar_birth_date',
        'is_leap_month',
        'referral_code',
        'is_referral_used',
        'phone_token',
        'social_id',
        'provider',
        'profile_photo_url',
        'social_nickname',
        'social_email',
        'social_data',
        'is_active',
        'is_marketing_agreed',
        'is_dormant',
        'last_login_at',
        'password',
        'user_role',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_marketing_agreed' => 'boolean',
        'is_dormant' => 'boolean',
        'is_referral_used' => 'boolean',
        'is_phone_verified' => 'boolean',
        'last_login_at' => 'datetime:Y-m-d H:i:s',
        'email_verified_at' => 'datetime:Y-m-d H:i:s',
        'deleted_at' => 'datetime:Y-m-d H:i:s',
    ];
    /**
     * 직렬화에서 제외할 속성들
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'social_id',
        'social_data',
    ];

    /**
     * 타입 변환이 필요한 속성들
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'social_data' => 'array',
            'is_active' => 'boolean',
            'is_marketing_agreed' => 'boolean',
            'is_dormant' => 'boolean',
            'is_referral_used' => 'boolean',
            'is_phone_verified' => 'boolean',
            'last_login_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'deleted_at' => 'datetime',
        ];
    }

    public function currency()
    {
        return $this->hasOne(Currency::class);
    }

    public function goal()
    {
        return $this->hasOne(Goal::class);
    }

    public function userVoucher()
    {
        return $this->hasOne(UserVoucher::class);
    }

    /**
     * 사용자의 디바이스 토큰들 조회
     *
     * @return HasMany
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * 사용자의 활성화된 디바이스 토큰들 조회
     *
     * @return HasMany
     */
    public function activeDeviceTokens(): HasMany
    {
        return $this->deviceTokens()->active();
    }

    /**
     * 사용자가 보낸 초대 목록
     */
    public function sentInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'user_id');
    }

    /**
     * 사용자가 받은 초대 목록
     */
    public function receivedInvitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'invited_user_id');
    }

    /**
     * 사용자의 초대 포인트 목록
     */
    public function invitationPoints(): HasMany
    {
        return $this->hasMany(InvitationPoint::class, 'user_id');
    }

    /**
     * 사용자 커런시 로그
     * @return HasMany
     */
    public function currencyLogs(): HasMany
    {
        return $this->hasMany(CurrencyLog::class);
    }

    /**
     * 사용자의 초대 랭킹 목록
     */
    public function invitationRankings(): HasMany
    {
        return $this->hasMany(InvitationRanking::class, 'user_id');
    }

    /**
     * 사용자의 스탬프 미션 목록
     */
    public function stampMissions(): HasMany
    {
        return $this->hasMany(StampMission::class);
    }

    /**
     * 사용자의 스탬프 미션 당첨 목록
     */
    public function stampMissionWinners(): HasMany
    {
        return $this->hasMany(StampMissionWinner::class);
    }

    /**
     * 사용자의 응모 목록
     */
    public function raffleEntries(): HasMany
    {
        return $this->hasMany(RaffleEntry::class);
    }

    /**
     * 사용자의 당첨 목록
     */
    public function raffleWinners(): HasMany
    {
        return $this->hasMany(RaffleWinner::class);
    }

    /**
     * 사용자의 앱 리뷰 정보
     */
    public function appReview()
    {
        return $this->hasOne(AppReview::class);
    }

    /**
     * 사용자의 로그인 제공자 조회
     *
     * @return string 'email' 또는 'social' 반환
     */
    public function getLoginProvider(): string
    {
        return $this->login_type === 'email' ? 'email' : 'social';
    }

    /**
     * 소셜 로그인 사용자 여부 확인
     *
     * @return bool 소셜 로그인 사용자면 true
     */
    public function isSocialLogin(): bool
    {
        return $this->login_type !== 'email';
    }

    /**
     * 로그인 가능 여부 확인
     *
     * @return bool 로그인 가능하면 true
     */
    public function canLogin(): bool
    {
        return $this->is_active && !$this->is_dormant;
    }

    /**
     * 사용자가 관리자인지 확인
     *
     * @return bool 관리자면 true, 아니면 false
     */
    public function isAdmin(): bool
    {
        return $this->user_role === self::ROLE_ADMIN;
    }

    /**
     * 사용자가 일반 회원인지 확인
     *
     * @return bool 일반 회원이면 true, 아니면 false
     */
    public function isUser(): bool
    {
        return $this->user_role === self::ROLE_USER;
    }

    /**
     * JWT 식별자 획득
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * JWT 커스텀 클레임 획득
     *
     * @return array
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'user_id' => $this->id,
            'email' => $this->email,
            'user_role' => $this->user_role,
        ];
    }

    /**
     * 사용자의 미션 목록
     */
    public function missions(): HasMany
    {
        return $this->hasMany(Mission::class);
    }

    /**
     * 사용자의 보석 목록
     */
    public function gems(): HasMany
    {
        return $this->hasMany(Gem::class);
    }

    /**
     * 사용자의 정상 상태 보석 목록
     */
    public function normalGems(): HasMany
    {
        return $this->gems()->normal();
    }

    /**
     * 사용자의 보석 인벤토리 목록
     */
    public function gemInventories(): HasMany
    {
        return $this->hasMany(GemInventory::class);
    }

    /**
     * 사용자의 보석 게임 데이터
     */
    public function userGemGame()
    {
        return $this->hasOne(UserGemGame::class);
    }

    /**
     * 사용자의 보석 강화 로그 목록
     */
    public function gemLogs(): HasMany
    {
        return $this->hasMany(GemLog::class);
    }

    /**
     * 사용자의 강화권 인벤토리
     */
    public function enhancementStones()
    {
        return $this->gemInventories()->where('item_type', GemInventory::ITEM_TYPE_ENHANCEMENT_STONE);
    }

    /**
     * 사용자의 파괴방지권 인벤토리
     */
    public function protectionStones()
    {
        return $this->gemInventories()->where('item_type', GemInventory::ITEM_TYPE_PROTECTION_STONE);
    }
}
