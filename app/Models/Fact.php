<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** หลักฐาน 1 ชิ้น แก้ทับไม่ได้ ข้อมูลเปลี่ยนให้เพิ่มชิ้นใหม่แทน ชิ้นเก่ายังเปิดดูได้ */
class Fact extends Model
{
    use InWorkspace;

    /** ชนิด => [ชื่อ, สี, ไอคอน, ใช้อย่างไร] */
    public const KINDS = [
        'customer' => ['ลูกค้ายืนยัน', 'success', 'patch-check', 'ลูกค้าพูดหรือเขียนมาเอง'],
        'source' => ['มีที่มา', 'info', 'link-45deg', 'มาจากแหล่งข้อมูลที่อนุมัติแล้ว'],
        'guess' => ['สันนิษฐาน', 'warning', 'question-circle', 'คาดเอง ใช้ตั้งคำถามเท่านั้น'],
    ];

    public const VIA = ['call' => 'โทรศัพท์', 'email' => 'อีเมล', 'meet' => 'พบกัน', 'chat' => 'แชต', 'web' => 'หน้าเว็บ'];

    protected $fillable = ['workspace_id', 'lead_id', 'kind', 'text', 'source_id', 'call_id', 'said_by', 'said_via', 'happened_on', 'replaces_id', 'ended_at', 'ended_note', 'created_by'];

    protected $casts = ['happened_on' => 'date', 'ended_at' => 'datetime'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** ยังใช้ได้: ไม่ถูกแทนหรือเลิกใช้ และแหล่งยังอนุมัติอยู่ */
    public function scopeLive(Builder $q): void
    {
        $q->whereNull('ended_at')->where(fn ($x) => $x->where('kind', '<>', 'source')->orWhereRelation('source', 'status', 'ok'));
    }

    /** อ้างอิงได้จริง ไม่รวมข้อสันนิษฐาน */
    public function scopeSolid(Builder $q): void
    {
        $q->live()->where('kind', '<>', 'guess');
    }

    public function isLive(): bool
    {
        return $this->ended_at === null && ($this->kind !== 'source' || $this->source?->status === 'ok');
    }
}
