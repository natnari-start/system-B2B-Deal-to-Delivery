<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** คู่มือขาย 1 ฉบับ no = 0 คือร่าง ฉบับที่ใช้อยู่คือเลขมากที่สุด */
class PlaybookVersion extends Model
{
    use InWorkspace;

    /** หมวด => [ชื่อ, ไอคอน, สรุป] */
    public const SECTIONS = [
        'screen' => ['คัดกรองโอกาส', 'funnel', 'รายไหนควรใช้เวลาต่อ'],
        'talk' => ['เริ่มบทสนทนา', 'chat-dots', 'สายแรกให้ลูกค้ายอมคุยต่อ'],
        'discover' => ['ค้นหาโจทย์และผู้เกี่ยวข้อง', 'search', 'ปัญหา ตัวเลข และคนตัดสินใจ'],
        'offer' => ['ออกแบบข้อเสนอ', 'file-earmark-text', 'ข้อเสนอที่ลูกค้าเอาไปเล่าต่อได้'],
        'objection' => ['จัดการข้อโต้แย้ง', 'shield-check', 'หาข้อกังวลจริงแล้วตอบด้วยหลักฐาน'],
        'follow' => ['ติดตามดีล', 'arrow-repeat', 'ทุกครั้งต้องมีเรื่องใหม่และงานถัดไป'],
        'close' => ['ปิดการขายพร้อมส่งมอบ', 'trophy', 'ตกลงเป็นเอกสารและส่งต่องาน'],
    ];

    /** ขั้นของดีล => หมวดที่ควรเปิดอ่าน */
    public const STAGE = [1 => 'screen', 2 => 'discover', 3 => 'offer', 4 => 'objection', 5 => 'close', 6 => 'close', 7 => 'close'];

    /** จุดติด => หมวดที่อธิบายเรื่องนี้ */
    public const BLOCKER = ['tech' => 'objection', 'price' => 'objection', 'decider' => 'discover', 'budget' => 'offer', 'docs' => 'offer', 'contract' => 'objection', 'legal' => 'close', 'silent' => 'follow'];

    public const ORIGINS = ['system' => 'ฉบับตั้งต้น', 'edit' => 'แก้ในระบบ', 'notion' => 'นำเข้าจาก Notion', 'copy' => 'คัดลอกจากพื้นที่อื่น', 'restore' => 'ย้อนฉบับ'];

    protected $fillable = ['workspace_id', 'no', 'base_no', 'origin', 'note', 'created_by', 'published_at'];

    protected $attributes = ['base_no' => null, 'note' => null, 'published_at' => null, 'created_by' => null];

    protected $casts = ['no' => 'integer', 'base_no' => 'integer', 'published_at' => 'datetime'];

    public function sections(): HasMany
    {
        return $this->hasMany(PlaybookSection::class);
    }

    public function blockers(): HasMany
    {
        return $this->hasMany(PlaybookBlocker::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** หมวดและจุดติดที่ต่างจากอีกฉบับ ใช้หลังโหลด sections และ blockers @return array<int, string> */
    public function changedFrom(?self $o): array
    {
        $key = fn (self $v) => $v->sections->mapWithKeys(fn ($s) => ['s:'.$s->item => $s->body])->all() + $v->blockers->mapWithKeys(fn ($b) => ['b:'.$b->item => json_encode($b->only(PlaybookBlocker::FIELDS))])->all();
        $a = $key($this);
        $b = $o ? $key($o) : [];

        return array_values(array_filter(array_keys($a), fn ($k) => ($b[$k] ?? null) !== $a[$k]));
    }
}
