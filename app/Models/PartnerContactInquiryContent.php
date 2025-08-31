<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerContactInquiryContent extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'inquiry_content',
    ];
    
    /**
     * 이 문의 내용을 사용하는 파트너 문의들을 가져옵니다.
     */
    public function partnerContacts(): HasMany
    {
        return $this->hasMany(PartnerContact::class, 'inquiry_content', 'id');
    }
}
