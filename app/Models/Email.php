<?php

namespace App\Models;

use App\Models\Concerns\HasFollowUp;
use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** อีเมลถึงลูกค้า 1 ฉบับ ส่งแล้วแก้ไม่ได้ ลบไม่ได้ */
class Email extends Model
{
    use HasFollowUp, InWorkspace;

    /** ส่งค้างเกินเวลานี้ถือว่าโปรเซสหยุดกลางทาง ให้ผู้ใช้ตรวจในกล่องส่งแล้วตัดสินใจ */
    public const STUCK_MINUTES = 5;

    protected $fillable = ['workspace_id', 'lead_id', 'contact_id', 'call_id', 'to_name', 'to_email', 'subject', 'body', 'next_step', 'follow_on', 'follow_kind', 'status', 'sent_via', 'sent_at', 'sending_at', 'sent_by', 'error', 'token', 'created_by', 'voided_at', 'voided_by', 'void_note'];

    protected $attributes = ['status' => 'draft', 'subject' => null, 'body' => null, 'to_name' => null, 'to_email' => null, 'next_step' => null, 'follow_on' => null, 'follow_kind' => null, 'sent_at' => null, 'sending_at' => null, 'sent_via' => null, 'error' => null, 'voided_at' => null, 'call_id' => null];

    protected $hidden = ['token'];

    protected $casts = ['follow_on' => 'date', 'sent_at' => 'datetime', 'sending_at' => 'datetime', 'voided_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (self $e) => $e->token ??= Str::random(48));
    }

    public function items(): HasMany
    {
        return $this->hasMany(EmailItem::class)->orderBy('id');
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function stuck(): bool
    {
        return $this->status === 'sending' && $this->sending_at?->lt(now()->subMinutes(self::STUCK_MINUTES));
    }

    /** ร่างที่ยังแก้ได้ */
    public function open(): bool
    {
        return $this->voided_at === null && ($this->status === 'draft' || $this->stuck());
    }
}
