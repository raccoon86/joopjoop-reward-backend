<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Voucher;
class Goal extends Model
{
    protected $fillable = [
        'user_id',
        'voucher_id',
        'start_date',
        'completed_date',
        'is_completed',
        'value',
        'is_acquired',
        'acquired_date',
        'voucher_code',
    ];

    protected $casts = [
        'start_date' => 'datetime:Y-m-d H:i',
        'completed_date' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
        'is_completed' => 'boolean',
        'value' => 'integer',
        'is_acquired' => 'boolean',
        'acquired_date' => 'datetime:Y-m-d H:i',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }
}
