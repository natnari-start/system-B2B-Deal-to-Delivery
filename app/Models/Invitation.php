<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** คำเชิญเข้าพื้นที่ทำงาน เก็บเฉพาะ hash ของรหัสในลิงก์ คนที่อ่านฐานข้อมูลได้ก็ใช้ลิงก์แทนไม่ได้ */
class Invitation extends Model
{
    public const DAYS = 7;

    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected $casts = ['expires_at' => 'datetime', 'accepted_at' => 'datetime', 'cancelled_at' => 'datetime'];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /** ออกรหัสใหม่ ลิงก์เดิมใช้ไม่ได้ทันที คืนลิงก์ที่แสดงได้ครั้งเดียว */
    public function issue(): string
    {
        $token = Str::random(48);
        $this->fill(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(self::DAYS), 'cancelled_at' => null])->save();

        return route('invite.show', $token);
    }

    public static function byToken(string $token): ?self
    {
        return self::where('token_hash', hash('sha256', $token))->with('workspace', 'role', 'inviter')->first();
    }

    /** ยังไม่ได้ใช้ และยังไม่ถูกยกเลิก (รวมที่หมดอายุแล้ว) */
    public function scopeOpen(Builder $q): void
    {
        $q->whereNull('accepted_at')->whereNull('cancelled_at');
    }

    public function state(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'accepted',
            $this->cancelled_at !== null => 'cancelled',
            $this->expires_at->isPast() => 'expired',
            default => 'pending',
        };
    }

    public function usable(): bool
    {
        return $this->state() === 'pending' && $this->workspace->is_active;
    }
}
