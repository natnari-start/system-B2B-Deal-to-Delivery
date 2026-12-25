<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** หลักฐาน 1 ชิ้นที่ส่งให้ AI กดแล้วเปิดต้นทางได้ */
class AiRunFact extends Model
{
    public $timestamps = false;

    public const ICONS = ['fact' => 'patch-check', 'source' => 'link-45deg', 'call' => 'telephone', 'task' => 'calendar-check', 'email' => 'envelope', 'note' => 'sticky', 'plan' => 'signpost-split', 'line' => 'text-paragraph'];

    protected $fillable = ['ai_run_id', 'ref', 'type', 'item_id', 'label', 'used'];

    protected $casts = ['used' => 'boolean'];

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'ai_run_id');
    }

    public function url(AiRun $r): ?string
    {
        return match ($this->type) {
            'fact' => route('leads.show', $r->lead_id).'#evidence',
            'source' => route('sources.show', $this->item_id),
            'call' => route('leads.show', $r->lead_id).'#touches',
            'task' => route('tasks.show', $this->item_id),
            'email' => route('emails.show', $this->item_id),
            'note' => route('leads.show', $r->lead_id),
            'plan' => $r->deal_id ? route('deals.plans', $r->deal_id) : null,
            default => null,
        };
    }
}
