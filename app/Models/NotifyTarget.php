<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ปลายทางนอกระบบ: LINE หรือ Telegram ของคนหนึ่งคน หรือของกลุ่ม */
class NotifyTarget extends Model
{
    public const CHANNELS = ['line' => ['LINE', 'line'], 'telegram' => ['Telegram', 'telegram']];

    protected $guarded = ['id'];

    protected $hidden = ['address'];

    protected $casts = ['is_active' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
