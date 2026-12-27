<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstagramCompetitor extends Model
{
    protected $fillable = ['instagram_brand_id', 'username'];

    protected $casts = [
        'snapshot' => 'array',
        'fetched_at' => 'datetime',
    ];

    public function brand()
    {
        return $this->belongsTo(InstagramBrand::class, 'instagram_brand_id');
    }
}
