<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityMove extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['activity_id', 'from_at', 'to_at', 'reason', 'user_id'];

    protected $casts = ['from_at' => 'datetime', 'to_at' => 'datetime', 'created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
