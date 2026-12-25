<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ฟอร์มที่ลูกค้าส่งจากหน้าเว็บ 1 ครั้ง เก็บข้อความยินยอมที่เห็นตอนนั้นไว้เป็นหลักฐาน */
class WebInquiry extends Model
{
    use InWorkspace;

    protected $fillable = ['workspace_id', 'lead_id', 'contact_id', 'product_id', 'company', 'name', 'phone', 'email', 'message', 'mail_ok', 'consent_at', 'consent_text', 'was_blocked', 'new_lead', 'dup_key', 'done_at', 'done_by', 'is_spam'];

    protected $attributes = ['lead_id' => null, 'contact_id' => null, 'product_id' => null, 'message' => null, 'mail_ok' => false, 'was_blocked' => false, 'new_lead' => false, 'done_at' => null, 'done_by' => null, 'is_spam' => false];

    protected $casts = ['mail_ok' => 'boolean', 'was_blocked' => 'boolean', 'new_lead' => 'boolean', 'is_spam' => 'boolean', 'consent_at' => 'datetime', 'done_at' => 'datetime'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** ผู้ดูแลทั้งทีมเห็นทุกคำขอ เซลส์เห็นของลีดตัวเอง */
    public function scopeSeenBy(Builder $q, User $u): void
    {
        $q->where('is_spam', false)->whereHas('lead', fn ($l) => $l->whereNull('leads.deleted_at')->when(! $u->can(Permissions::MANAGE), fn ($x) => $x->where('owner_id', $u->id)));
    }

    /** ยังไม่มีใครกดจัดการ และยังไม่ได้ติดต่อลีดนี้หลังส่งฟอร์มมา */
    public function scopeWaiting(Builder $q): void
    {
        $q->whereNull('web_inquiries.done_at')->whereHas('lead', fn ($l) => $l->where(fn ($x) => $x->whereNull('leads.touched_at')->orWhereColumn('leads.touched_at', '<', 'web_inquiries.created_at')));
    }

    public function isWaiting(): bool
    {
        return ! $this->done_at && (! $this->lead?->touched_at || $this->lead->touched_at->lt($this->created_at));
    }
}
