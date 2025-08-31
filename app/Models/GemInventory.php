<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GemInventory extends Model
{
    use HasFactory;

    const ITEM_TYPE_ENHANCEMENT_STONE = 'enhancement_stone';
    const ITEM_TYPE_PROTECTION_STONE = 'protection_stone';

    protected $fillable = [
        'user_id',
        'item_type',
        'quantity',
        'total_obtained',
        'total_used',
        'last_obtained_at',
        'last_used_at',
    ];

    protected $casts = [
        'last_obtained_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    /**
     * 유저
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 아이템 추가
     */
    public function addItem(int $amount, string $source = 'unknown'): void
    {
        $this->increment('quantity', $amount);
        $this->increment('total_obtained', $amount);
        
        $this->update(['last_obtained_at' => now()]);
    }

    /**
     * 아이템 사용
     */
    public function useItem(int $amount = 1): bool
    {
        if ($this->quantity < $amount) {
            return false;
        }
        
        $this->decrement('quantity', $amount);
        $this->increment('total_used', $amount);
        $this->update(['last_used_at' => now()]);
        
        return true;
    }

    /**
     * 아이템 사용 가능 여부
     */
    public function canUse(int $amount = 1): bool
    {
        return $this->quantity >= $amount;
    }

    /**
     * 아이템 타입명 조회
     */
    public function getItemTypeName(): string
    {
        return match($this->item_type) {
            self::ITEM_TYPE_ENHANCEMENT_STONE => '강화권',
            self::ITEM_TYPE_PROTECTION_STONE => '파괴방지권',
            default => '알 수 없는 아이템'
        };
    }

    /**
     * 강화권 조회
     */
    public function scopeEnhancementStones($query, int $userId)
    {
        return $query->where('user_id', $userId)
                     ->where('item_type', self::ITEM_TYPE_ENHANCEMENT_STONE);
    }

    /**
     * 파괴방지권 조회
     */
    public function scopeProtectionStones($query, int $userId)
    {
        return $query->where('user_id', $userId)
                     ->where('item_type', self::ITEM_TYPE_PROTECTION_STONE);
    }

    /**
     * 특정 유저의 아이템 조회 또는 생성
     */
    public static function getOrCreateForUser(int $userId, string $itemType): self
    {
        return self::firstOrCreate(
            [
                'user_id' => $userId,
                'item_type' => $itemType
            ],
            [
                'quantity' => 0,
                'total_obtained' => 0,
                'total_used' => 0,
            ]
        );
    }

    /**
     * 유저의 강화권 조회 또는 생성
     */
    public static function getEnhancementStoneForUser(int $userId): self
    {
        return self::getOrCreateForUser($userId, self::ITEM_TYPE_ENHANCEMENT_STONE);
    }

    /**
     * 유저의 파괴방지권 조회 또는 생성
     */
    public static function getProtectionStoneForUser(int $userId): self
    {
        return self::getOrCreateForUser($userId, self::ITEM_TYPE_PROTECTION_STONE);
    }
}
