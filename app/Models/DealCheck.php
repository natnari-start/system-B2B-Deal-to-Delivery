<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealCheck extends Model
{
    protected $fillable = ['deal_id', 'item', 'state', 'text', 'fact_id'];

    protected $attributes = ['text' => null, 'fact_id' => null];

    public function fact(): BelongsTo
    {
        return $this->belongsTo(Fact::class);
    }

    /** นับเมื่อเลือกลูกค้ายืนยัน และหลักฐานยังใช้ได้อยู่ */
    public function counts(): bool
    {
        return $this->state === 'ok' && $this->fact && $this->fact->kind === 'customer' && $this->fact->ended_at === null;
    }
}
