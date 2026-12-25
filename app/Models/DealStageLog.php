<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealStageLog extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = ['open' => ['เปิดดีล', 'plus-circle'], 'move' => ['ย้ายขั้น', 'arrow-right-circle'], 'back' => ['ถอยขั้น', 'arrow-left-circle'], 'pause' => ['พักไว้', 'pause-circle'], 'resume' => ['กลับมาทำต่อ', 'play-circle'], 'lost' => ['ไม่ได้งาน', 'x-circle'], 'reopen' => ['เปิดใหม่', 'arrow-counterclockwise']];

    protected $fillable = ['deal_id', 'from_stage', 'to_stage', 'event', 'proof', 'user_id'];

    protected $casts = ['created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
