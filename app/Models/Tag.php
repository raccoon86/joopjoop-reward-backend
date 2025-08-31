<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $fillable = ['name', 'tag_type_id'];

    public function tagType()
    {
        return $this->belongsTo(TagType::class);
    }
}
