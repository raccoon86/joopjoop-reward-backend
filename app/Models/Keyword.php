<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{

    protected $fillable = [
        'shop_id',
        'name',
        'is_active',
        'is_visit_mission',
        'is_report',
        'report_count',
        'is_phone',
        'is_address',
        'is_attraction',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_visit_mission' => 'boolean',
        'is_report' => 'boolean',
        'is_phone' => 'boolean',
        'is_address' => 'boolean',
        'is_attraction' => 'boolean',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
