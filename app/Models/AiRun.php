<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use App\Services\Ai\Redactor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ขอให้ AI ทำงาน 1 ครั้ง ผลเป็นข้อเสนอเสมอ ไม่แก้ข้อมูลเอง */
class AiRun extends Model
{
    use InWorkspace;

    /** งาน => [ชื่อ, ไอคอน] */
    public const JOBS = ['brief' => ['บรีฟก่อนโทร', 'chat-quote'], 'notes' => ['แยกโน้ตการโทร', 'list-check'], 'mail' => ['ร่างอีเมล', 'envelope'], 'deal' => ['วิเคราะห์ดีล', 'stars']];

    /** ค้างเกินนี้ถือว่าเซิร์ฟเวอร์ตัดกลางทาง ทำใหม่ได้ */
    public const STUCK = 180;

    protected $fillable = ['workspace_id', 'user_id', 'lead_id', 'deal_id', 'email_id', 'job', 'status', 'model', 'hash', 'playbook_no', 'sent', 'names', 'result', 'error', 'tokens_in', 'tokens_out', 'cost', 'verdict', 'verdict_by', 'started_at', 'finished_at'];

    protected $attributes = ['status' => 'queued', 'deal_id' => null, 'email_id' => null, 'playbook_no' => null, 'result' => null, 'error' => null, 'tokens_in' => 0, 'tokens_out' => 0, 'cost' => 0, 'verdict' => null, 'verdict_by' => null, 'started_at' => null, 'finished_at' => null];

    protected $casts = ['names' => 'array', 'result' => 'array', 'cost' => 'integer', 'started_at' => 'datetime', 'finished_at' => 'datetime'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(AiRunFact::class)->orderBy('id');
    }

    /** ผลที่ใส่ชื่อจริงกลับแล้ว สำหรับแสดงบนจอ */
    public function answer(): array
    {
        return Redactor::restore($this->result ?? [], $this->names ?? []);
    }
}
