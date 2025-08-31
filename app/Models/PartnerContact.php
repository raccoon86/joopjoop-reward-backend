<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerContact extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'email',
        'phone',
        'business_number',
        'inquiry_content',
        'is_privacy_agreed',
    ];
    
    protected $casts = [
        'is_privacy_agreed' => 'boolean',
    ];
    
    /**
     * 이 파트너 문의의 문의 내용을 가져옵니다.
     */
    public function inquiryContent(): BelongsTo
    {
        return $this->belongsTo(PartnerContactInquiryContent::class, 'inquiry_content', 'id');
    }
}
