<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** แหล่งข้อมูลของลีด แก้ได้เฉพาะตอนเป็นร่าง อนุมัติแล้วแก้ไม่ได้ ทำได้แค่เลิกใช้ */
class Source extends Model
{
    use InWorkspace;

    public const KINDS = ['web' => ['หน้าเว็บ', 'globe2'], 'doc' => ['เอกสาร', 'file-earmark-text'], 'other' => ['อื่น ๆ', 'journal']];

    protected $fillable = ['workspace_id', 'lead_id', 'kind', 'title', 'url', 'seen_on', 'body', 'file_path', 'file_name', 'status', 'created_by', 'decided_by', 'decided_at', 'decided_note'];

    protected $attributes = ['status' => 'draft', 'body' => null, 'url' => null, 'file_path' => null, 'file_name' => null];

    protected $casts = ['seen_on' => 'date', 'decided_at' => 'datetime'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
