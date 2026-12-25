<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Lead;
use App\Support\LeadKeys;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ลบข้อมูลส่วนตัวของผู้ติดต่อ 1 คนออกจากทุกที่ที่ระบบเก็บ ประวัติและตัวเลขในรายงานยังอยู่ แต่บอกไม่ได้ว่าเป็นใคร
 * รายชื่อห้ามติดต่อเก็บเป็นค่า hash อยู่แล้วจึงคงไว้ ไม่งั้นเพิ่มเบอร์เดิมกลับมาแล้วระบบจับไม่ได้
 */
class Forget
{
    public const WORD = 'ผู้ติดต่อ';

    /** เตือนล่วงหน้ากี่วันก่อนลบอัตโนมัติ */
    public const WARN = 7;

    /** ลบได้รอบละไม่เกินนี้ โฮสต์เล็กจึงไม่หยุดกลางทาง ที่เหลือทำวันถัดไป */
    private const BATCH = 300;

    /** ข้อความอิสระที่คนพิมพ์ชื่อไว้ได้ ตาราง => [คอลัมน์] ทุกตารางมี lead_id */
    private const TEXTS = [
        'calls' => ['note', 'promise', 'next_step', 'void_note'], 'emails' => ['subject', 'body', 'next_step', 'void_note'], 'facts' => ['text', 'said_by', 'ended_note'],
        'activities' => ['title', 'note', 'outcome', 'cancel_note'], 'web_inquiries' => ['message', 'name'], 'sources' => ['title', 'body', 'decided_note'], 'deals' => ['name', 'next_step', 'status_note', 'received_by'],
    ];

    /** ข้อความของดีล ผูกผ่าน deal_id */
    private const DEAL_TEXTS = ['deal_plans' => ['approach', 'next_step', 'note', 'checks'], 'deal_checks' => ['text'], 'deal_stage_logs' => ['proof']];

    public function __construct(private LeadService $leads, private Audit $audit) {}

    public function contact(Contact $c): void
    {
        DB::transaction(function () use ($c) {
            $l = Lead::withTrashed()->findOrFail($c->lead_id);
            $swap = $this->swapper($c);
            DB::table('calls')->where('contact_id', $c->id)->update(['contact_name' => null]);
            DB::table('emails')->where('contact_id', $c->id)->update(['to_name' => null, 'to_email' => null]);
            // ผู้ติดต่อเคยถูกลบแล้วเพิ่มใหม่ สายเก่าไม่ผูกเลขแต่ยังมีชื่ออยู่
            DB::table('calls')->where('lead_id', $l->id)->where('contact_name', $c->name)->update(['contact_name' => null]);
            DB::table('emails')->where('lead_id', $l->id)->where(fn ($q) => $q->where('to_name', $c->name)->when($c->email, fn ($x, $m) => $x->orWhere('to_email', $m)))->update(['to_name' => null, 'to_email' => null]);
            foreach (self::TEXTS as $t => $cols) {
                $this->clean(DB::table($t)->where('lead_id', $l->id), $t, $cols, $swap);
            }
            foreach (self::DEAL_TEXTS as $t => $cols) {
                $this->clean(DB::table($t)->whereIn('deal_id', DB::table('deals')->where('lead_id', $l->id)->select('id')), $t, $cols, $swap);
            }
            $this->clean(DB::table('leads')->where('id', $l->id), 'leads', ['note', 'opener', 'questions', 'next_step', 'source_note', 'about'], $swap);
            $this->clean(DB::table('dnc_events')->where('lead_id', $l->id), 'dnc_events', ['label', 'note', 'lift_reason', 'lift_proof'], $swap);
            $this->clean(DB::table('activity_moves')->whereIn('activity_id', DB::table('activities')->where('lead_id', $l->id)->select('id')), 'activity_moves', ['reason'], $swap);
            $this->clean(DB::table('email_items')->whereIn('email_id', DB::table('emails')->where('lead_id', $l->id)->select('id')), 'email_items', ['label'], $swap);
            $this->clean(DB::table('ai_runs')->where('lead_id', $l->id), 'ai_runs', ['names', 'sent', 'result'], $swap);
            $this->clean(DB::table('notices')->where(fn ($q) => $q->where('url', 'like', '%/leads/'.$l->id)->orWhere('title', 'like', '%'.$c->name.'%')->orWhere('body', 'like', '%'.$c->name.'%')), 'notices', ['title', 'body'], $swap);
            $this->clean(DB::table('audit_logs')->where('subject', 'lead:'.$l->id), 'audit_logs', ['description', 'changes'], $swap);
            // เบอร์บริษัทที่เป็นเบอร์ของคนนี้เอง
            if ($c->phone_key && $l->phone_key === $c->phone_key) {
                DB::table('leads')->where('id', $l->id)->update(['phone' => null, 'phone_key' => null]);
            }
            $main = $c->is_main;
            $c->delete();
            $l->unsetRelation('contacts');
            if ($main && $next = $l->contacts()->first()) {
                Contact::withoutTimestamps(fn () => $next->update(['is_main' => true]));
            }
            $this->leads->refresh($l);
        });
    }

    private function clean($q, string $table, array $cols, \Closure $swap): void
    {
        foreach ($q->get(['id', ...$cols]) as $r) {
            $new = [];
            foreach ($cols as $k) {
                if ($r->$k !== null && ($x = $swap((string) $r->$k, in_array($k, ['checks', 'changes', 'names', 'result'], true))) !== $r->$k) {
                    $new[$k] = $x;
                }
            }
            $new && DB::table($table)->where('id', $r->id)->update($new);
        }
    }

    /** แทนชื่อเต็ม เบอร์ทุกแบบที่เขียน และอีเมล ชื่อเล่นหรือคำที่พิมพ์ต่างออกไประบบไม่รู้จัก */
    private function swapper(Contact $c): \Closure
    {
        $re = [];
        $name = trim((string) preg_replace('/^(คุณ|นาย|นางสาว|นาง|น\.ส\.|ดร\.|Mr\.?|Mrs\.?|Ms\.?)\s*/iu', '', (string) $c->name));
        if ($name !== '') {
            $full = str_replace(' ', '\s+', preg_quote(preg_replace('/\s+/u', ' ', $name), '/'));
            // ชื่อสั้นเจอในคำอื่นได้ ต้องมีคำนำหน้าหรือยืนเดี่ยว
            $re[] = mb_strlen($name) >= 5 ? '/((คุณ|นาย|นางสาว|นาง|น\.ส\.|ดร\.)\s*)?'.$full.'/iu' : '/(คุณ|นาย|นางสาว|นาง|น\.ส\.|ดร\.)\s*'.$full.'(?![\p{L}\p{M}])|(?<![\p{L}\p{M}])'.$full.'(?![\p{L}\p{M}])/iu';
            $first = explode(' ', $name)[0];
            if ($first !== $name && mb_strlen($first) >= 2) {
                $re[] = '/(คุณ|นาย|นางสาว|นาง|น\.ส\.|ดร\.)\s*'.preg_quote($first, '/').(mb_strlen($first) >= 4 ? '' : '(?![\p{L}\p{M}])').'/iu'; // ไทยเขียนติดกัน ชื่อยาวพอไม่ต้องรอช่องว่าง
            }
        }
        if ($c->email) {
            $re[] = '/'.preg_quote($c->email, '/').'/iu';
        }
        if ($k = LeadKeys::phone($c->phone)) {
            $re[] = '/(?<!\d)(?:\+?66[\s\-.]*|0)'.implode('[\s\-.()]*', str_split(ltrim($k, '0'))).'(?!\d)/u';
        }

        return function (string $s, bool $json) use ($re) {
            if (! $json) {
                return (string) preg_replace($re, self::WORD, $s);
            }
            $d = json_decode($s, true);
            if (! is_array($d)) {
                return $s;
            }
            $was = $d;
            array_walk_recursive($d, function (&$v) use ($re) {
                is_string($v) && $v = (string) preg_replace($re, self::WORD, $v);
            });

            return $d === $was ? $s : json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        };
    }

    /* ---------------- ลบอัตโนมัติ ---------------- */

    /** จำนวนเดือนที่เก็บ 0 = ไม่ลบอัตโนมัติ */
    public static function months(): int
    {
        return max(0, (int) setting('privacy.months'));
    }

    /**
     * ผู้ติดต่อที่ครบกำหนดภายใน $ahead วัน รวมคนที่อยู่ในลีดที่ลบไปแล้ว
     * ไม่แตะลีดที่มีดีลค้าง งานค้าง หรือลูกค้าที่ปิดการขายแล้ว (ถ้าตั้งให้เก็บ)
     */
    public static function due(int $ahead = 0, ?int $months = null): Builder
    {
        $m = $months ?? self::months();
        $cut = $m > 0 ? today()->addDays($ahead)->subMonthsNoOverflow($m)->toDateTimeString() : '1970-01-01 00:00:00';
        $day = substr($cut, 0, 10);
        $none = fn (string $t, \Closure $w) => fn ($s) => $s->from($t)->selectRaw('1')->whereColumn($t.'.lead_id', 'contacts.lead_id')->where($w);

        return Contact::query()->where('contacts.updated_at', '<', $cut)
            ->whereNotExists($none('calls', fn ($q) => $q->where('calls.called_at', '>=', $cut)->orWhere('calls.created_at', '>=', $cut)))
            ->whereNotExists($none('emails', fn ($q) => $q->where('emails.updated_at', '>=', $cut)))
            ->whereNotExists($none('facts', fn ($q) => $q->where('facts.created_at', '>=', $cut)->orWhere('facts.happened_on', '>=', $day)))
            ->whereNotExists($none('web_inquiries', fn ($q) => $q->where('web_inquiries.created_at', '>=', $cut)))
            ->whereNotExists($none('activities', fn ($q) => $q->whereIn('activities.status', ['planned', 'doing'])->orWhere('activities.updated_at', '>=', $cut)))
            ->whereNotExists($none('deals', fn ($q) => $q->whereNull('deals.deleted_at')->where('deals.status', '<>', 'lost')->where(fn ($x) => $x->where('deals.stage', '<', 7)->orWhere('deals.status', 'paused')->when(self::keepWon(), fn ($y) => $y->orWhere('deals.stage', 7))
                ->orWhereExists(fn ($p) => $p->from('deal_payments')->selectRaw('1')->whereColumn('deal_payments.deal_id', 'deals.id')->whereColumn('paid', '<', 'amount')))));
    }

    /** ลูกค้าที่ส่งมอบแล้วเก็บไว้ ปิดได้ */
    public static function keepWon(): bool
    {
        return setting('privacy.keep_won', '1') === '1';
    }

    /** วันแรกที่ลบได้ เปิดใช้หรือลดจำนวนเดือนแล้วรอให้ทีมเห็นคำเตือนก่อน */
    public static function startsOn(): ?Carbon
    {
        return ($d = setting('privacy.from')) ? Carbon::parse($d) : null;
    }

    /** เรียกจากงานรายวัน @return int จำนวนคนที่ลบ */
    public function sweep(): int
    {
        if (! self::months() || (self::startsOn()?->isFuture() ?? true)) {
            return 0;
        }
        $n = [];
        foreach (self::due()->orderBy('contacts.id')->limit(self::BATCH)->get() as $c) {
            rescue(function () use ($c, &$n) {
                $this->contact($c);
                $n[$c->workspace_id] = ($n[$c->workspace_id] ?? 0) + 1;
            });
        }
        foreach ($n as $ws => $x) {
            $this->audit->log('lead.forget', 'ลบข้อมูลผู้ติดต่อที่ไม่เคลื่อนไหวเกิน '.self::months().' เดือน '.$x.' คน', [], $ws);
        }

        return array_sum($n);
    }
}
