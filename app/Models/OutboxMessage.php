<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ข้อความที่รอส่งออก LINE หรือ Telegram ส่งไม่ได้ไม่กระทบการบันทึกงาน */
class OutboxMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['next_at' => 'datetime', 'sent_at' => 'datetime', 'tries' => 'integer'];

    public function target(): BelongsTo
    {
        return $this->belongsTo(NotifyTarget::class, 'notify_target_id');
    }
}
