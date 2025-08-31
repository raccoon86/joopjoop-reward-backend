<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class TagType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'color',
    ];

    /**
     * 검색 가능한 속성
     */
    protected $searchable = [
        'name',
    ];

    /**
     * 날짜로 취급할 속성
     */
    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];
}
