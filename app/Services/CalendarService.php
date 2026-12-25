<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityMove;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use App\Support\Notify\Notifier;
use App\Support\Ui\Ui;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** งานในปฏิทินทุกทางเข้าผ่านที่นี่ วันติดตามของลีดคำนวณจากงานที่ค้างอยู่ */
class CalendarService
{
    public function __construct(private WorkspaceContext $ctx) {}

    /** คนที่รับงานได้: สมาชิกทุกบทบาทของพื้นที่ รวมทีมสนับสนุน @return array<int, string> */
    public function people(): array
    {
        $ws = $this->ctx->current();

        return ($ws ? $ws->users()->where('is_active', true)->get() : collect())->concat(User::where('is_owner', true)->where('is_active', true)->get())->unique('id')->sortBy('name')->pluck('name', 'id')->all();
    }

    /** ห้ามติดต่อ: ปิดงานที่ต้องคุยกับลูกค้า ยกเว้นเรื่องตามสัญญาที่ผู้จัดการเปิดไว้ */
    public function guard(string $type, ?Lead $l, ?Contact $c = null, string $field = 'type'): void
    {
        if (! Activity::TYPES[$type][2] || ! $l || (in_array($type, Activity::CONTRACT, true) && $l->dnc_at && $l->contract_ok)) {
            return;
        }
        if ($l->dnc_at || $c?->is_blocked) {
            throw ValidationException::withMessages([$field => 'ห้ามติดต่อ '.($l->dnc_at ? $l->company : $c->name).' อยู่ ทำได้เฉพาะงานภายใน']);
        }
    }

    public function create(array $d): Activity
    {
        $a = Activity::create($d + ['workspace_id' => $this->ctx->id(), 'created_by' => auth()->id()]);
        $this->tell($a);
        $this->sync($a->lead_id);

        return $a;
    }

    /** แจ้งคนที่ได้รับงาน ไม่แจ้งงานที่ตั้งให้ตัวเอง */
    public function tell(Activity $a): void
    {
        if ($a->assignee_id && $a->assignee_id !== auth()->id() && $a->isOpen()) {
            $a->loadMissing('lead');
            Notifier::now('assigned', $a->id.':'.$a->assignee_id.':'.$a->starts_at->timestamp, $a->workspace_id, 'ได้รับมอบหมายงาน '.$a->title, trim(($a->lead?->company ?? 'งานภายใน').' '.Ui::date($a->starts_at, $a->has_time ? 'time' : 'short')), route('tasks.go', $a, false), $a->assignee_id);
        }
    }

    public function move(Activity $a, Carbon $to, bool $time, string $why): void
    {
        DB::transaction(function () use ($a, $to, $time, $why) {
            ActivityMove::create(['activity_id' => $a->id, 'from_at' => $a->starts_at, 'to_at' => $to, 'reason' => mb_substr($why, 0, 300), 'user_id' => auth()->id()]);
            $a->update(['starts_at' => $to, 'has_time' => $time]);
            $this->sync($a->lead_id);
        });
    }

    public function finish(Activity $a, Carbon $at, string $outcome): void
    {
        $a->update(['status' => 'done', 'actual_at' => $at, 'outcome' => $outcome, 'done_by' => auth()->id()]);
        $this->sync($a->lead_id);
    }

    public function cancel(Activity $a, string $why): void
    {
        $a->update(['status' => 'cancelled', 'cancel_note' => $why]);
        $this->sync($a->lead_id);
    }

    /**
     * งานที่ระบบสร้างให้จากสาย อีเมล หรือแผน มีค้างได้ชิ้นเดียวต่อที่มา
     * วันเปลี่ยนให้เลื่อนชิ้นเดิมพร้อมเหตุผล ไม่สร้างซ้ำ
     */
    public function put(string $origin, array $d, string $why): Activity
    {
        $a = Activity::open()->where('origin', $origin)->where('lead_id', $d['lead_id'])->when($d['deal_id'] ?? null, fn ($q, $v) => $q->where('deal_id', $v))->first();
        if (! $a) {
            return $this->create($d + ['origin' => $origin]);
        }
        $was = $a->assignee_id;
        if (! $a->starts_at->equalTo($d['starts_at'])) {
            $this->move($a, Carbon::parse($d['starts_at']), (bool) ($d['has_time'] ?? false), $why);
        }
        $a->update(array_diff_key($d, ['starts_at' => 1, 'workspace_id' => 1]));
        if ($a->assignee_id !== $was) {
            $this->tell($a);
        }
        $this->sync($a->lead_id);

        return $a;
    }

    /** ยกเลิกงานค้างทั้งชุด */
    public function cancelWhere(\Closure $where, string $why): int
    {
        $rows = Activity::open()->tap($where)->get();
        $rows->each(fn ($a) => $a->update(['status' => 'cancelled', 'cancel_note' => $why]));
        $rows->pluck('lead_id')->filter()->unique()->each(fn ($id) => $this->sync($id));

        return $rows->count();
    }

    /** วันติดตามของลีด = งานที่ต้องติดต่อลูกค้าที่ใกล้ที่สุด */
    public function sync(?int $lead): void
    {
        if ($lead) {
            $a = Activity::open()->where('lead_id', $lead)->whereIn('type', Activity::contactTypes())->orderBy('starts_at')->orderBy('id')->first();
            Lead::withTrashed()->whereKey($lead)->toBase()->update(['follow_on' => $a?->starts_at->toDateString(), 'follow_kind' => $a?->kind, 'next_step' => $a?->title]);
        }
    }
}
