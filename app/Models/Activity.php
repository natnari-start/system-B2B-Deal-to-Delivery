<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** งานหรือนัดในปฏิทิน */
class Activity extends Model
{
    use InWorkspace;

    /** ชนิด => [ชื่อ, ไอคอน, ต้องติดต่อลูกค้า, ต้องผูกดีล] */
    public const TYPES = [
        'call' => ['โทรติดตาม', 'telephone', true, false],
        'meet' => ['นัดพบหรือประชุม', 'people', true, false],
        'demo' => ['สาธิตระบบ', 'easel', true, false],
        'mail' => ['ส่งอีเมลหรือเอกสาร', 'envelope', true, false],
        'internal' => ['งานภายใน', 'clipboard-check', false, false],
        'pay' => ['การชำระเงิน', 'cash-coin', true, true],
        'close' => ['ปิดการขาย', 'pen', true, true],
        'deliver' => ['ส่งมอบ', 'truck', true, true],
    ];

    /** เรื่องตามสัญญา ผู้จัดการเปิดให้คุยได้แม้ลูกค้าไม่รับการติดต่อเรื่องขาย */
    public const CONTRACT = ['pay', 'deliver'];

    public const OPEN = ['planned', 'doing'];

    protected $fillable = ['workspace_id', 'lead_id', 'deal_id', 'contact_id', 'assignee_id', 'type', 'title', 'starts_at', 'has_time', 'kind', 'status', 'note', 'origin', 'actual_at', 'outcome', 'cancel_note', 'done_by', 'created_by'];

    protected $attributes = ['status' => 'planned', 'kind' => 'team', 'has_time' => false, 'lead_id' => null, 'deal_id' => null, 'contact_id' => null, 'assignee_id' => null, 'note' => null, 'origin' => null, 'actual_at' => null, 'outcome' => null, 'cancel_note' => null, 'created_by' => null];

    protected $casts = ['starts_at' => 'datetime', 'actual_at' => 'datetime', 'has_time' => 'boolean'];

    /** ชนิดที่ต้องคุยกับลูกค้า @return array<int, string> */
    public static function contactTypes(): array
    {
        return array_keys(array_filter(self::TYPES, fn ($t) => $t[2]));
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class)->withTrashed();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function moves(): HasMany
    {
        return $this->hasMany(ActivityMove::class)->orderByDesc('id');
    }

    public function scopeOpen(Builder $q): void
    {
        $q->whereIn('activities.status', self::OPEN);
    }

    /** ไม่รวมงานของลีดหรือดีลที่ลบไปแล้ว */
    public function scopeAlive(Builder $q): void
    {
        $q->where(fn ($x) => $x->whereNull('activities.lead_id')->orWhereHas('lead', fn ($l) => $l->whereNull('leads.deleted_at')))->where(fn ($x) => $x->whereNull('activities.deal_id')->orWhereHas('deal', fn ($d) => $d->whereNull('deals.deleted_at')));
    }

    /** คนที่เห็นลีดเห็นงานทั้งทีม คนอื่นเห็นเฉพาะงานที่ตัวเองรับผิดชอบ */
    public function scopeSeenBy(Builder $q, User $u): void
    {
        $u->can(Permissions::LEADS) ?: $q->where('assignee_id', $u->id);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function late(): bool
    {
        return $this->isOpen() && ($this->has_time ? $this->starts_at->isPast() : $this->starts_at->lt(today()));
    }

    /** ผู้รับผิดชอบ คนที่แก้ลีดนั้นได้ หรือคนสร้างงานภายใน */
    public function editableBy(User $u): bool
    {
        return $this->assignee_id === $u->id || $u->can(Permissions::MANAGE) || ($this->lead ? $this->lead->editableBy($u) : $this->created_by === $u->id);
    }
}
