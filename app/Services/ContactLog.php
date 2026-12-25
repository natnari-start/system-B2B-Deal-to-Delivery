<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Call;
use App\Models\Contact;
use App\Models\Email;
use App\Models\Fact;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;

/** บันทึกการโทร และสรุปวันติดตามของลีดจากการติดต่อครั้งล่าสุด */
class ContactLog
{
    public function __construct(private Audit $audit, private LeadService $leads, private DoNotContact $dnc, private CalendarService $calendar) {}

    /**
     * @param array{call: array, products: array<int, string>, needs: array<int, string>, mail_ok: ?string, informed: bool, done: array<int, int>} $d
     * @return array{0: Call, 1: bool} สาย และ true = เพิ่งสร้าง
     */
    public function call(Lead $l, ?Contact $c, array $d): array
    {
        return DB::transaction(function () use ($l, $c, $d) {
            Lead::whereKey($l->id)->lockForUpdate()->first(); // กดสองครั้งพร้อมกันให้เข้าคิว
            if ($old = Call::where('workspace_id', $l->workspace_id)->where('request_id', $d['call']['request_id'])->first()) {
                return [$old, false];
            }
            $call = Call::create($d['call'] + ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'contact_id' => $c?->id, 'contact_name' => $c?->name, 'user_id' => auth()->id()]);
            $this->products($call, $l, $d['products']);
            foreach ($call->reached() ? $d['needs'] : [] as $t) {
                Fact::create(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'call_id' => $call->id, 'kind' => 'customer', 'text' => $t, 'said_by' => $c?->name ?? 'ผู้รับสาย', 'said_via' => 'call', 'happened_on' => $call->called_at->toDateString(), 'created_by' => auth()->id()]);
            }
            if ($c && $call->reached()) {
                $c->fill(array_filter(['mail_ok' => $d['mail_ok'], 'mail_ok_on' => $d['mail_ok'] ? $call->called_at->toDateString() : null]));
                if ($d['informed'] && ! $c->informed_on) {
                    $c->fill(['informed_on' => $call->called_at->toDateString(), 'informed_via' => 'call']);
                }
                $c->save();
            }
            if ($l->status === 'new' && in_array($call->result, ['talked', 'callback'], true)) {
                $l->update(['status' => 'talking']);
            }
            $this->leads->refresh($l); // ความต้องการที่ยืนยันนับเป็นข้อมูลอ้างอิงด้วย
            // งานที่สายนี้ทำเสร็จ ผู้ใช้เป็นคนติ๊ก ระบบไม่ปิดงานให้เองเงียบ ๆ
            foreach (Activity::open()->where('lead_id', $l->id)->whereKey($d['done'] ?? [])->get() as $a) {
                $this->calendar->finish($a, $call->called_at, Call::RESULTS[$call->result][0].($call->note ? ': '.mb_substr($call->note, 0, 500) : ''));
            }
            if ($this->isLatest($call)) {
                $this->follow($l, $call);
            }
            $this->sync($l);
            $this->audit->log('call.create', 'โทรหา '.($c?->name ?? $l->company).' ผล'.Call::RESULTS[$call->result][0], [], $l->workspace_id, 'lead:'.$l->id);
            if ($call->result === 'stop') {
                $note = 'ขอทางโทรศัพท์ '.$call->called_at->format('d/m/').($call->called_at->year + 543);
                $c && ($c->phone_key || $c->email) ? $this->dnc->contact($l, $c, 'ask', $note) : $this->dnc->lead($l, 'ask', $note);
            }

            return [$call, true];
        });
    }

    /** @param array<int, string> $products เลขสินค้า => ความสนใจ */
    public function products(Call $call, Lead $l, array $products): void
    {
        $call->products()->sync(array_map(fn ($i) => ['interest' => $i], $products));
        $l->products()->syncWithoutDetaching(array_keys($products));
        $this->leads->refresh($l);
    }

    /** ยกเลิกสาย: ความต้องการที่บันทึกจากสายนี้เลิกนับด้วย */
    public function voidCall(Call $call, string $why): void
    {
        DB::transaction(function () use ($call, $why) {
            $call->update(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_note' => $why]);
            Fact::where('call_id', $call->id)->whereNull('ended_at')->update(['ended_at' => now(), 'ended_note' => 'ยกเลิกสายที่บันทึกไว้']);
            $this->leads->refresh($call->lead);
            if ($call->follow_on && $this->isLatest($call)) {
                $this->calendar->cancelWhere(fn ($q) => $q->where('lead_id', $call->lead_id)->where('origin', 'follow')->whereDate('starts_at', $call->follow_on), 'ยกเลิกสายที่นัดไว้');
            }
            $this->sync($call->lead);
            $this->audit->log('call.void', 'ยกเลิกบันทึกสายของ '.$call->lead->company, ['note' => ['old' => null, 'new' => $why]], $call->workspace_id, 'lead:'.$call->lead_id);
        });
    }

    /** งานติดตามที่ค้างเป็นของการติดต่อครั้งล่าสุดเท่านั้น */
    public function isLatest(Call $c): bool
    {
        return ! Call::valid()->where('lead_id', $c->lead_id)->whereKeyNot($c->id)->where('called_at', '>', $c->called_at)->whereNotNull('follow_on')->exists()
            && ! Email::valid()->where('lead_id', $c->lead_id)->where('status', 'sent')->where('sent_at', '>', $c->called_at)->whereNotNull('follow_on')->exists();
    }

    /** เวลาที่ติดต่อล่าสุด ส่วนวันติดตามคำนวณจากปฏิทิน */
    public function sync(Lead $l): void
    {
        $a = Call::valid()->where('lead_id', $l->id)->max('called_at');
        $b = Email::valid()->where('lead_id', $l->id)->where('status', 'sent')->max('sent_at');
        Lead::withTrashed()->whereKey($l->id)->toBase()->update(['touched_at' => max($a, $b)]);
        $this->calendar->sync($l->id);
    }

    /** วันติดตามจากสายหรืออีเมลกลายเป็นงานในปฏิทิน ลีดหนึ่งมีงานติดตามที่ระบบสร้างให้ค้างได้ชิ้นเดียว */
    public function follow(Lead $l, Call|Email $from): void
    {
        if ($from->follow_on) {
            $this->calendar->put('follow', ['lead_id' => $l->id, 'workspace_id' => $l->workspace_id, 'contact_id' => $from->contact_id, 'type' => 'call', 'title' => $from->next_step ?: 'ติดตามผล', 'starts_at' => $from->follow_on->copy()->startOfDay(), 'has_time' => false, 'kind' => $from->follow_kind ?? 'team', 'assignee_id' => $l->owner_id ?? auth()->id()],
                $from instanceof Call ? 'นัดใหม่จากการโทร' : 'นัดใหม่จากอีเมล');
        }
    }
}
