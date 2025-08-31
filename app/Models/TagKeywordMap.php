<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagKeywordMap extends Model
{
    protected $fillable = ['tag_id', 'keyword_id'];

    public function tag()
    {
        return $this->belongsTo(Tag::class);
    }

    public function keyword()
    {
        return $this->belongsTo(Keyword::class);
    }
}
