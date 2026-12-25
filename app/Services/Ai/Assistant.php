<?php

namespace App\Services\Ai;

use App\Models\AiRun;
use App\Models\Deal;
use App\Models\Email;
use App\Models\Lead;
use App\Models\User;
use App\Services\DoNotContact;
use App\Services\Playbook\Playbook;
use App\Support\Ui\Ui;
use Illuminate\Support\Facades\DB;

/** รับงาน เรียก AI ตรวจคำตอบ และคิดเพดาน ผลที่ได้เป็นข้อเสนอเสมอ คนเป็นคนกดใช้ */
class Assistant
{
    public function __construct(private OpenRouter $ai, private Playbook $book, private DoNotContact $dnc) {}

    /** @return ?string null = ใช้ได้ ไม่งั้นเป็นเหตุผลที่แสดงได้ */
    public static function blocked(User $u): ?string
    {
        if (! OpenRouter::on()) {
            return 'ยังไม่ได้เปิดใช้ AI ทำต่อด้วยมือได้ตามปกติ';
        }
        if (self::spent() >= self::cap() * 1e6) {
            return 'เดือนนี้ใช้ AI ครบเพดานที่ตั้งไว้แล้ว ทำต่อด้วยมือได้ตามปกติ';
        }
        if (AiRun::where('user_id', $u->id)->where('created_at', '>=', today())->count() >= (int) setting('ai.daily', '30')) {
            return 'วันนี้คุณใช้ AI ครบ '.setting('ai.daily', '30').' ครั้งแล้ว ทำต่อด้วยมือได้ตามปกติ';
        }

        return null;
    }

    public static function cap(): float
    {
        return (float) setting('ai.cap', '10');
    }

    /** ใช้ไปเดือนนี้ทั้งระบบ หน่วยล้านส่วนของดอลลาร์ */
    public static function spent(): int
    {
        return (int) AiRun::where('created_at', '>=', now()->startOfMonth())->sum('cost');
    }

    /**
     * เตรียมข้อความที่จะส่ง ยังไม่ส่ง ใช้ทั้งตอนดูก่อนส่งและตอนส่งจริง
     *
     * @return array{pack: Pack, messages: array, schema: array, max: int, hash: string, playbook: ?int}
     */
    public function prepare(string $job, Lead $l, User $by, ?Deal $d = null, ?Email $e = null, string $text = ''): array
    {
        $this->dnc->guard($l, $e?->contact);
        $l->loadMissing('industry', 'products');
        $p = new Pack($l);
        $no = null;
        [$messages, $schema, $max] = match ($job) {
            'brief' => Tasks::brief($p->facts()->sources()->note()->touches(), $l),
            'notes' => Tasks::notes($this->lines($p, $text), $l),
            'mail' => Tasks::mail($e->call ? $p->call($e->call)->facts() : $p->touches()->facts(), $e, $by),
            'deal' => (function () use ($p, $d, &$no) {
                $v = $this->book->live($d->workspace_id);
                $no = $v->no;

                return Tasks::deal($p->facts()->touches($d), $d, $v);
            })(),
        };
        if (! $p->solid()) {
            throw new AiFailed($job === 'notes' ? 'จดสิ่งที่คุยก่อน แล้วให้ AI แยกให้' : 'ยังไม่มีหลักฐานให้ AI ใช้ เพิ่มสิ่งที่ลูกค้าพูด แหล่งที่อนุมัติแล้ว หรือโน้ตฝ่ายขายก่อน');
        }
        if (Redactor::leaks(implode("\n", array_column($messages, 'content')), $p->contacts)) {
            throw new AiFailed('พบชื่อหรือช่องทางติดต่อของลูกค้าในข้อความ ระบบจึงไม่ส่ง ตรวจโน้ตหรือข้อมูลบริษัท แล้วลองใหม่');
        }

        return ['pack' => $p, 'messages' => $messages, 'schema' => $schema, 'max' => $max, 'playbook' => $no, 'hash' => hash('sha256', $job.'|'.setting('ai.model').'|'.json_encode($messages))];
    }

    private function lines(Pack $p, string $text): Pack
    {
        foreach (array_slice(array_values(array_filter(array_map('trim', preg_split('/\R/u', mb_substr($text, 0, 5000))))), 0, 60) as $i => $t) {
            $p->add('line', $i + 1, 'บรรทัดที่ '.($i + 1), 'โน้ตบรรทัดที่ '.($i + 1), $t);
        }

        return $p;
    }

    /** หลักฐานเหมือนเดิมใช้ผลเดิม ไม่เรียกซ้ำ ไม่งั้นเข้าคิว */
    public function start(string $job, Lead $l, User $by, ?Deal $d = null, ?Email $e = null, string $text = '', bool $again = false): AiRun
    {
        $x = $this->prepare($job, $l, $by, $d, $e, $text);
        $same = AiRun::where('workspace_id', $l->workspace_id)->where('job', $job)->where('hash', $x['hash'])->where('lead_id', $l->id)->when($d, fn ($q) => $q->where('deal_id', $d->id))->when($e, fn ($q) => $q->where('email_id', $e->id));
        if ($run = (clone $same)->whereIn('status', ['queued', 'running'])->where('created_at', '>', now()->subSeconds(AiRun::STUCK * 2))->latest('id')->first()) {
            return $run; // กดซ้ำหรือสองแท็บ รองานเดียวกัน
        }
        if (! $again && ($run = (clone $same)->where('status', 'done')->where(fn ($q) => $q->whereNull('verdict')->orWhere('verdict', '<>', 'bad'))->where('created_at', '>', now()->subDays(30))->latest('id')->first())) {
            return $run;
        }
        if ($why = self::blocked($by)) {
            throw new AiFailed($why);
        }

        return DB::transaction(function () use ($job, $l, $by, $d, $e, $x) {
            $run = AiRun::create(['workspace_id' => $l->workspace_id, 'user_id' => $by->id, 'lead_id' => $l->id, 'deal_id' => $d?->id, 'email_id' => $e?->id, 'job' => $job, 'model' => (string) setting('ai.model'), 'hash' => $x['hash'], 'playbook_no' => $x['playbook'],
                'sent' => json_encode(['messages' => $x['messages'], 'schema' => $x['schema'], 'max' => $x['max']], JSON_UNESCAPED_UNICODE), 'names' => $x['pack']->red->names()]);
            foreach ($x['pack']->items as $ref => $i) {
                $run->facts()->create(['ref' => $ref, 'type' => $i['type'], 'item_id' => $i['id'], 'label' => $x['pack']->red->clean($i['label'])]);
            }

            return $run;
        });
    }

    /** ทำงานที่เข้าคิว เรียกจากหน้าจอหรือ cron ก็ได้ จองก่อนจึงไม่ทำซ้ำ */
    public function work(AiRun $run): AiRun
    {
        $n = AiRun::whereKey($run->id)->where(fn ($q) => $q->where('status', 'queued')->orWhere(fn ($x) => $x->where('status', 'running')->where('started_at', '<', now()->subSeconds(AiRun::STUCK))))->update(['status' => 'running', 'started_at' => now()]);
        $run->refresh();
        if (! $n) {
            return $run;
        }
        $spent = ['in' => 0, 'out' => 0, 'cost' => 0];
        try {
            if ($run->lead->dnc_at) { // เพิ่งตั้งห้ามติดต่อระหว่างรอคิว
                throw new AiFailed('รายนี้ห้ามติดต่อแล้ว ระบบจึงไม่ส่งข้อมูลให้ AI');
            }
            $s = json_decode((string) $run->sent, true);
            $r = OpenRouter::safe(fn () => $this->ai->ask($run->model, $s['messages'], $s['schema'], $s['max']));
            $spent = ['in' => $r['in'], 'out' => $r['out'], 'cost' => $r['cost']];
            $a = $this->check($run, $r['data'], $s['messages'][1]['content']);
            DB::transaction(function () use ($run, $a, $spent) {
                $run->update(['status' => 'done', 'result' => $a, 'error' => null, 'finished_at' => now(), 'tokens_in' => $spent['in'], 'tokens_out' => $spent['out'], 'cost' => $spent['cost']]);
                $used = [];
                array_walk_recursive($a, function ($v) use (&$used) {
                    is_string($v) && preg_match('/^E\d+$/', $v) && $used[] = $v;
                });
                $run->facts()->whereIn('ref', $used ?: [''])->update(['used' => true]);
            });
        } catch (\Throwable $e) {
            $e instanceof AiFailed || report($e);
            $spent = $e instanceof AiSpent ? $e->spent : $spent;
            $run->update(['status' => 'failed', 'error' => mb_substr($e instanceof AiFailed ? $e->getMessage() : 'AI ทำงานไม่สำเร็จ ลองใหม่อีกครั้ง', 0, 300), 'finished_at' => now(), 'tokens_in' => $spent['in'], 'tokens_out' => $spent['out'], 'cost' => $spent['cost']]);
        }

        return $run->refresh();
    }

    private function check(AiRun $run, array $data, string $sent): array
    {
        // สร้างรายการเลขหลักฐานจากที่ส่งไปจริงตอนนั้น ไม่ใช่จากฐานข้อมูลตอนนี้
        $p = new Pack($run->lead);
        foreach (json_decode($sent, true)['evidence'] ?? [] as $i) {
            $k = $i['kind'] ?? '';
            $p->items[$i['id']] = ['type' => '', 'id' => 0, 'label' => '', 'kind' => $k, 'solid' => $k !== 'สันนิษฐาน', 'said' => in_array($k, ['ลูกค้ายืนยัน', 'บันทึกการโทร', 'ผลของนัดกับลูกค้า'], true), 'date' => $i['date'] ?? null, 'text' => $i['text'] ?? ''];
        }
        $a = match ($run->job) {
            'brief' => Tasks::checkBrief($data, $p), 'notes' => Tasks::checkNotes($data, $p), 'mail' => Tasks::checkMail($data, $p), default => Tasks::checkDeal($data, $p),
        };

        return $a + ['strange' => Tasks::strange($a, $sent)];
    }

    /** งานที่ผู้ใช้ปิดหน้าไปก่อน */
    public static function tick(): void
    {
        foreach (AiRun::where(fn ($q) => $q->where('status', 'queued')->where('created_at', '<', now()->subSeconds(30)))->orWhere(fn ($q) => $q->where('status', 'running')->where('started_at', '<', now()->subSeconds(AiRun::STUCK)))->where('created_at', '>', now()->subDay())->oldest('id')->limit(1)->get() as $r) {
            app(self::class)->work($r);
        }
    }

    /** ข้อความที่ส่งออกเก็บไว้ให้ตรวจได้ 90 วัน งานที่ไม่สำเร็จลบทั้งรายการ ยกเว้นที่เสียเงินแล้ว */
    public static function sweep(): void
    {
        AiRun::where('created_at', '<', now()->subDays(90))->whereNotNull('sent')->update(['sent' => null]);
        AiRun::where('created_at', '<', now()->subDays(90))->where('status', '<>', 'done')->where('cost', 0)->delete();
    }

    /** ข้อความอ่านง่ายสำหรับปุ่มดูก่อนส่ง */
    public static function readable(array $messages): string
    {
        return implode("\n\n", array_map(fn ($m) => ($m['role'] === 'system' ? 'คำสั่ง' : 'ข้อมูล')."\n".$m['content'], $messages));
    }

    public static function when(AiRun $r): string
    {
        return $r->finished_at?->isToday() ? 'วันนี้ '.$r->finished_at->format('H:i') : Ui::date($r->finished_at, 'time');
    }
}
