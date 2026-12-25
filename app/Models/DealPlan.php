<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** แผนของดีล 1 ฉบับ บันทึกแล้วไม่แก้ เพิ่มฉบับใหม่แทน */
class DealPlan extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['deal_id', 'no', 'blocker', 'approach', 'next_step', 'next_type', 'assignee_id', 'review_at', 'note', 'checks', 'stage', 'playbook_no', 'ai_run_id', 'created_by'];

    protected $casts = ['review_at' => 'datetime', 'created_at' => 'datetime', 'checks' => 'array', 'no' => 'integer', 'playbook_no' => 'integer'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
