<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use App\Support\LeadKeys;
use App\Support\Privacy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    use InWorkspace;

    public const ROLES = ['decide' => 'ผู้ตัดสินใจ', 'influence' => 'ผู้มีอิทธิพล', 'user' => 'ผู้ใช้งาน', 'tech' => 'ฝ่ายเทคนิค', 'buy' => 'จัดซื้อ', 'other' => 'อื่น ๆ'];

    public const GOT = ['other' => 'หามาเอง', 'self' => 'เจ้าตัวให้มา'];

    public const MAIL = ['yes' => 'อนุญาต', 'no' => 'ไม่อนุญาต'];

    public const VIA = ['call' => 'โทรศัพท์', 'email' => 'อีเมล', 'meet' => 'พบกัน', 'chat' => 'แชต'];

    protected $fillable = ['workspace_id', 'lead_id', 'name', 'title', 'role', 'phone', 'email', 'origin', 'is_main', 'got_from', 'got_on', 'informed_on', 'informed_via', 'mail_ok', 'mail_ok_on'];

    protected $casts = ['is_main' => 'boolean', 'is_blocked' => 'boolean', 'got_on' => 'date', 'mail_ok_on' => 'date', 'informed_on' => 'date'];

    protected $attributes = ['is_blocked' => false, 'got_from' => 'other', 'informed_on' => null, 'informed_via' => null, 'mail_ok' => null, 'mail_ok_on' => null, 'title' => null, 'role' => null, 'origin' => null, 'is_main' => false];

    protected static function booted(): void
    {
        static::saving(function (self $c) {
            $c->got_on ??= today();
            $c->phone_key = LeadKeys::phone($c->phone);
            $c->email = $c->email ? mb_strtolower(trim($c->email)) : null;
        });
        // ลบคนแล้ว ข้อมูลส่วนตัวในฟอร์มที่เคยส่งต้องหายไปด้วย
        static::deleting(fn (self $c) => WebInquiry::where('contact_id', $c->id)->update(['name' => null, 'phone' => null, 'email' => null]));
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function reachable(): bool
    {
        return ! $this->is_blocked && ($this->phone_key !== null || $this->email !== null);
    }

    /** ข้อมูลที่หามาเองต้องแจ้งเจ้าตัวภายในกำหนด เจ้าตัวให้มาเองไม่ต้อง */
    public function mustInform(): bool
    {
        return $this->got_from === 'other' && $this->informed_on === null && $this->reachable();
    }

    /** ที่มาที่บอกเจ้าตัวได้จริง ว่าง = ยังไม่มีใครใส่ ห้ามเดาแทน */
    public function knownOrigin(): ?string
    {
        return in_array(trim((string) $this->origin), ['', 'นำเข้าจาก Excel'], true) ? null : trim($this->origin);
    }

    public function informBy(): \Illuminate\Support\Carbon
    {
        return ($this->got_on ?? $this->created_at ?? today())->copy()->addDays(Privacy::DAYS);
    }

    public function scopeUninformed(Builder $q): void
    {
        $q->where('got_from', 'other')->whereNull('informed_on')->where('is_blocked', false)->where(fn ($x) => $x->whereNotNull('phone_key')->orWhereNotNull('email'))
            ->whereHas('lead', fn ($l) => $l->whereNull('dnc_at')->where('status', '<>', 'closed'));
    }
}
