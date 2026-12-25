<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Call;
use App\Models\Deal;
use App\Models\DealCheck;
use App\Models\DealPayment;
use App\Models\DealPlan;
use App\Models\DealReceipt;
use App\Models\DealStageLog;
use App\Models\Fact;
use App\Support\Money;
use App\Support\Ui\Ui;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** กฎของดีล: ย้ายขั้นต้องมีหลักฐาน แผนเก็บเป็นฉบับ ยอดเงินคำนวณจากที่รับจริง */
class DealService
{
    public function __construct(private Audit $audit, private CalendarService $calendar) {}

    public function open(array $d, array $products): Deal
    {
        return DB::transaction(function () use ($d, $products) {
            $deal = Deal::create($d + ['stage' => 1, 'stage_at' => now(), 'created_by' => auth()->id()]);
            $deal->products()->sync($products);
            $deal->lead->products()->syncWithoutDetaching($products);
            app(LeadService::class)->refresh($deal->lead);
            $this->log($deal, 1, 1, 'open', null);
            $this->say('deal.create', $deal, 'เปิดดีล '.$deal->name.' ของ '.$deal->lead->company);

            return $deal;
        });
    }

    /* ---------------- ขั้น ---------------- */

    /** ขั้นที่ต้องแสดงหลักฐานเมื่อย้ายไป $to รวมขั้นที่ข้าม @return array<int, int> */
    public function between(Deal $d, int $to): array
    {
        return $to > $d->stage ? range($d->stage + 1, $to) : [];
    }

    /** ขั้นเสนอแนวทางดูจากความพร้อมที่ยืนยันแล้ว ว่าง = ผ่าน @return array<int, string> */
    public function missingForOffer(Deal $d): array
    {
        $ok = $d->checks()->with('fact')->get()->filter->counts()->pluck('item')->all();

        return array_values(array_filter([in_array('problem', $ok, true) ? null : 'ปัญหาที่ต้องการแก้', array_intersect(['decider', 'users'], $ok) ? null : 'ผู้ตัดสินใจ หรือผู้ใช้งานและผู้ตรวจ']));
    }

    /** @param array $in ค่าจากฟอร์มที่ตรวจรูปแบบแล้ว */
    public function move(Deal $deal, int $to, array $in): void
    {
        DB::transaction(function () use ($deal, $to, $in) {
            $d = Deal::whereKey($deal->id)->lockForUpdate()->first();
            if ($d->stage !== $deal->stage || $d->status !== 'open') {
                throw ValidationException::withMessages(['to' => 'มีคนเปลี่ยนขั้นของดีลนี้ไปแล้ว รีเฟรชหน้าแล้วดูอีกครั้ง']);
            }
            $from = $d->stage;
            $set = ['stage' => $to, 'stage_at' => now()];
            $say = [];
            if ($to < $from) {
                $say[] = $in['reason'];
                $set += ($to < 6 ? ['close_ref' => null, 'closed_on' => null] : []) + ($to < 7 ? ['delivered_on' => null, 'received_by' => null] : []);
            }
            foreach ($this->between($d, $to) as $s) {
                $say[] = $this->proof($d, $s, $in, $set);
            }
            $d->update($set);
            $this->log($d, $from, $to, $to < $from ? 'back' : 'move', implode("\n", array_filter($say)));
            $this->say('deal.stage', $d, $d->name.' '.($to < $from ? 'ถอยไป' : 'ย้ายไป').'ขั้น'.Deal::STAGES[$to][0], ['stage' => ['old' => Deal::STAGES[$from][0], 'new' => Deal::STAGES[$to][0]]]);
            if ($to === 7) {
                $this->calendar->cancelWhere(fn ($q) => $q->where('deal_id', $d->id)->whereIn('origin', ['plan', 'pause']), 'ส่งมอบแล้ว');
            }
        });
        $deal->refresh();
    }

    /** ตรวจหลักฐานของขั้น คืนข้อความสำหรับประวัติ */
    private function proof(Deal $d, int $s, array $in, array &$set): string
    {
        $need = function (array $f) use ($in, $s) {
            if ($miss = array_filter($f, fn ($k) => trim((string) ($in[$k] ?? '')) === '', ARRAY_FILTER_USE_KEY)) {
                throw ValidationException::withMessages(array_map(fn ($t) => 'ขั้น'.Deal::STAGES[$s][0].'ต้องมี'.$t, $miss));
            }
        };
        $day = fn (string $k) => Ui::date($in[$k], 'long');
        switch ($s) {
            case 2:
                $need(['call_id' => 'สายที่ลูกค้าบอกว่าสนใจ']);
                $c = Call::valid()->where('lead_id', $d->lead_id)->whereIn('result', ['talked', 'callback'])->find((int) $in['call_id']);
                if (! $c) {
                    throw ValidationException::withMessages(['call_id' => 'เลือกสายที่ได้คุยกับลูกค้ารายนี้']);
                }

                return 'สายวันที่ '.Ui::date($c->called_at, 'time').($c->contact_name ? ' กับ '.$c->contact_name : '').(($in['agree'] ?? '') !== '' ? ': '.$in['agree'] : '');
            case 3:
                if ($m = $this->missingForOffer($d)) {
                    throw ValidationException::withMessages(['checks' => 'ลูกค้ายังไม่ยืนยัน: '.implode(' และ ', $m)]);
                }

                return 'ลูกค้ายืนยันปัญหาและผู้เกี่ยวข้องแล้ว';
            case 4:
                $need(['offer_on' => 'วันที่ส่งข้อเสนอ', 'offer_docs' => 'เอกสารที่ส่ง']);

                return 'ส่งข้อเสนอ '.$day('offer_on').': '.$in['offer_docs'];
            case 5:
                $need(['agree_by' => 'ชื่อผู้ตัดสินใจ', 'agree_on' => 'วันที่ตกลง', 'agree_via' => 'ช่องทาง']);

                return $in['agree_by'].' ตกลงซื้อ '.$day('agree_on').' ทาง'.Fact::VIA[$in['agree_via']];
            case 6:
                $need(['close_ref' => 'เลขใบสั่งซื้อหรือสัญญา', 'closed_on' => 'วันที่ยืนยัน']);
                $set['close_ref'] = trim($in['close_ref']);
                $set['closed_on'] = $in['closed_on'];
                $this->record($d, 'close', 'ปิดการขาย '.$d->name, $in['closed_on'], 'เลขอ้างอิง '.$set['close_ref']);

                return 'เลขอ้างอิง '.$set['close_ref'].' ยืนยันวันที่ '.$day('closed_on');
            default:
                $need(['delivered_on' => 'วันส่งมอบจริง', 'received_by' => 'ชื่อผู้รับมอบ']);
                $set['delivered_on'] = $in['delivered_on'];
                $set['received_by'] = trim($in['received_by']);
                $this->record($d, 'deliver', 'ส่งมอบ '.$d->name, $in['delivered_on'], 'ผู้รับมอบ '.$set['received_by']);

                return 'ส่งมอบ '.$day('delivered_on').' ผู้รับมอบ '.$set['received_by'];
        }
    }

    /** เหตุการณ์จริงลงปฏิทินเป็นงานที่เสร็จแล้ว ถ้ามีนัดค้างอยู่ให้ปิดนัดนั้นแทนการสร้างซ้ำ */
    private function record(Deal $d, string $type, string $title, string $on, string $outcome): void
    {
        $at = Carbon::parse($on);
        $a = Activity::open()->where('deal_id', $d->id)->where('type', $type)->orderBy('starts_at')->first()
            ?? $this->calendar->create(['lead_id' => $d->lead_id, 'deal_id' => $d->id, 'workspace_id' => $d->workspace_id, 'type' => $type, 'title' => mb_substr($title, 0, 300), 'starts_at' => $at, 'assignee_id' => auth()->id(), 'kind' => 'agreed', 'origin' => $type]);
        $this->calendar->finish($a, $at, $outcome);
    }

    public function pause(Deal $d, string $until, ?string $note): void
    {
        DB::transaction(function () use ($d, $until, $note) {
            $d->update(['status' => 'paused', 'paused_until' => $until, 'status_note' => $note, 'lost_reason' => null]);
            $this->log($d, $d->stage, $d->stage, 'pause', 'ถึง '.Ui::date($until, 'long').($note ? ': '.$note : ''));
            $this->calendar->cancelWhere(fn ($q) => $q->where('deal_id', $d->id)->where('origin', 'plan'), 'พักดีลไว้');
            $this->calendar->put('pause', ['lead_id' => $d->lead_id, 'deal_id' => $d->id, 'type' => 'internal', 'title' => 'กลับมาดูดีล '.$d->name, 'starts_at' => Carbon::parse($until), 'has_time' => false, 'assignee_id' => $d->assignee_id ?? $d->lead->owner_id], 'เปลี่ยนวันกลับมา');
            $this->say('deal.status', $d, 'พักดีล '.$d->name);
        });
    }

    public function lose(Deal $d, string $reason, ?string $note): void
    {
        DB::transaction(function () use ($d, $reason, $note) {
            $d->update(['status' => 'lost', 'lost_reason' => $reason, 'status_note' => $note, 'paused_until' => null]);
            $this->log($d, $d->stage, $d->stage, 'lost', Deal::LOST[$reason].($note ? ': '.$note : ''));
            $this->calendar->cancelWhere(fn ($q) => $q->where('deal_id', $d->id), 'ดีลไม่ได้งาน');
            $this->say('deal.status', $d, 'ดีล '.$d->name.' ไม่ได้งาน '.Deal::LOST[$reason]);
        });
    }

    public function resume(Deal $d, ?string $note): void
    {
        DB::transaction(function () use ($d, $note) {
            $was = $d->status;
            $d->update(['status' => 'open', 'paused_until' => null, 'lost_reason' => null, 'status_note' => null]);
            $this->log($d, $d->stage, $d->stage, $was === 'lost' ? 'reopen' : 'resume', $note);
            $this->calendar->cancelWhere(fn ($q) => $q->where('deal_id', $d->id)->where('origin', 'pause'), 'กลับมาทำต่อแล้ว');
            $this->say('deal.status', $d, 'เปิดดีล '.$d->name.' ทำต่อ');
        });
    }

    private function log(Deal $d, int $from, int $to, string $event, ?string $proof): void
    {
        DealStageLog::create(['deal_id' => $d->id, 'from_stage' => $from, 'to_stage' => $to, 'event' => $event, 'proof' => $proof ?: null, 'user_id' => auth()->id()]);
    }

    public function say(string $action, Deal $d, string $text, array $changes = []): void
    {
        $this->audit->log($action, $text, $changes, $d->workspace_id, 'lead:'.$d->lead_id);
    }

    /* ---------------- ความพร้อม 9 ข้อ ---------------- */

    /** @param ?array $new หลักฐานใหม่ที่กรอกในฟอร์มเดียวกัน */
    public function check(Deal $d, string $item, string $state, ?string $text, ?int $fact, ?array $new): void
    {
        DB::transaction(function () use ($d, $item, $state, $text, $fact, $new) {
            if ($state === 'ok' && $new) {
                $fact = Fact::create($new + ['workspace_id' => $d->workspace_id, 'lead_id' => $d->lead_id, 'kind' => 'customer', 'text' => $text, 'created_by' => auth()->id()])->id;
                app(LeadService::class)->refresh($d->lead);
            }
            DealCheck::updateOrCreate(['deal_id' => $d->id, 'item' => $item], ['state' => $state, 'text' => $state === 'none' ? null : $text, 'fact_id' => $state === 'ok' ? $fact : null]);
            $this->recount($d);
            $this->say('deal.check', $d, $d->name.' '.Deal::CHECKS[$item][0].' เป็น'.Deal::STATES[$state][0]);
        });
    }

    public function recount(Deal $d): void
    {
        $n = $d->checks()->with('fact')->get()->filter->counts()->count();
        if ($n !== $d->ready) {
            Deal::withoutTimestamps(fn () => $d->forceFill(['ready' => $n])->saveQuietly());
        }
    }

    /* ---------------- แผน ---------------- */

    /** @return ?DealPlan ฉบับล่าสุดที่ไม่ตรงกับฉบับที่ผู้ใช้เปิดไว้ null = บันทึกแล้ว */
    public function plan(Deal $deal, int $base, array $v): ?DealPlan
    {
        return DB::transaction(function () use ($deal, $base, $v) {
            $d = Deal::whereKey($deal->id)->lockForUpdate()->first();
            if ($d->plan_no !== $base) {
                return $d->plans()->with('author', 'assignee')->first();
            }
            $checks = $d->checks()->with('fact')->get()->map(fn ($c) => ['item' => $c->item, 'state' => $c->state, 'text' => $c->text, 'fact_id' => $c->fact_id, 'counts' => $c->counts()])->all();
            DealPlan::create($v + ['deal_id' => $d->id, 'no' => $base + 1, 'stage' => $d->stage, 'checks' => $checks, 'created_by' => auth()->id()]);
            $d->update(['plan_no' => $base + 1, 'blocker' => $v['blocker'], 'next_step' => $v['next_step'], 'assignee_id' => $v['assignee_id'], 'review_at' => $v['review_at']]);
            $this->calendar->put('plan', ['lead_id' => $d->lead_id, 'deal_id' => $d->id, 'type' => $v['next_type'], 'title' => $v['next_step'], 'starts_at' => $v['review_at'], 'has_time' => $v['review_at']->format('H:i') !== '00:00', 'assignee_id' => $v['assignee_id']], 'แผนฉบับที่ '.($base + 1));
            $this->say('deal.plan', $d, 'บันทึกแผนฉบับที่ '.($base + 1).' ของ '.$d->name);

            return null;
        });
    }

    /* ---------------- เงิน ---------------- */

    /** @return bool true = บันทึกใหม่ false = กดซ้ำ */
    public function receive(DealPayment $p, array $v): bool
    {
        return DB::transaction(function () use ($p, $v) {
            $p = DealPayment::whereKey($p->id)->lockForUpdate()->first();
            if (DealReceipt::where('request_id', $v['request_id'])->exists()) {
                return false;
            }
            $left = $p->amount - $p->paid;
            if ($v['amount'] > $left) {
                throw ValidationException::withMessages(['amount' => $left > 0 ? 'งวดนี้ค้างอยู่ '.Money::show($left).' รับเกินไม่ได้' : 'งวดนี้ชำระครบแล้ว']);
            }
            $p->receipts()->create($v + ['created_by' => auth()->id()]);
            $this->total($p);
            $this->say('deal.receive', $p->deal, 'รับเงิน '.Money::show($v['amount']).' '.$p->label.' ของ '.$p->deal->name);

            return true;
        });
    }

    public function voidReceipt(DealReceipt $r, string $why): void
    {
        DB::transaction(function () use ($r, $why) {
            $p = DealPayment::whereKey($r->deal_payment_id)->lockForUpdate()->first();
            $r->update(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_note' => $why]);
            $this->total($p);
            $this->say('deal.void', $p->deal, 'ยกเลิกรับเงิน '.Money::show($r->amount).' '.$p->label.' ของ '.$p->deal->name, ['note' => ['old' => null, 'new' => $why]]);
        });
    }

    private function total(DealPayment $p): void
    {
        $p->forceFill(['paid' => (int) $p->receipts()->whereNull('voided_at')->sum('amount')])->save();
    }
}
