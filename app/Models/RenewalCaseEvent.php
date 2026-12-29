<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenewalCaseEvent extends Model
{
    protected $fillable = ['renewal_case_id', 'from_status', 'to_status', 'note', 'attachment_path', 'automatic', 'user_id'];

    protected $casts = ['automatic' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
