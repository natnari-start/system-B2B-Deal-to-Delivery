<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Call;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\DealPayment;
use App\Models\DealReceipt;
use App\Models\DncEvent;
use App\Models\Email;
use App\Models\Lead;
use App\Models\Product;
use App\Support\Money;
use App\Support\Privacy;
use App\Support\Ui\Ui;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ตัวเลขของรายงานทุกตัว หน้าหลัก หน้าจอ กระดาษ และ Excel ใช้คำสั่งชุดเดียวกัน ตัวเลขจึงตรงกันเสมอ
 * $who = เลขผู้ใช้ เห็นเฉพาะลีดที่คนนั้นดูแล null = ทั้งทีม
 *
 * ผลของแต่ละรายงาน: kpis, chart, tables => [title, cols => [key => [ชื่อ, ชนิด]], rows, sum], note
 * ชนิด: text money int rate days date / เงินเป็นสตางค์
 */
class ReportService
{
    private const NOBODY = 'ไม่มีผู้ดูแล';

    public function build(string $key, string $from, string $to, ?int $who): array
    {
        return $this->{$key.'Report'}($from, $to, $who) + ['kpis' => [], 'chart' => null, 'tables' => [], 'note' => null];
    }

    /* ---------------- ฐานตัวเลขที่ใช้ร่วมกับหน้าหลัก ---------------- */

    public function deals(?int $who): Builder
    {
        return Deal::here()->alive()->when($who !== null, fn ($q) => $q->whereRelation('lead', 'owner_id', $who));
    }

    /** ปิดการขายแล้วในช่วง นับตามวันที่ยืนยันเลขอ้างอิง */
    public function won(string $from, string $to, ?int $who): Builder
    {
        return $this->deals($who)->where('stage', '>=', 6)->where('status', '<>', 'lost')->whereDate('closed_on', '>=', $from)->whereDate('closed_on', '<=', $to);
    }

    /** ไม่ได้งานในช่วง นับตามวันที่กดครั้งล่าสุด @return Collection<int, Deal> */
    public function lost(string $from, string $to, ?int $who): Collection
    {
        return $this->deals($who)->where('status', 'lost')->with('lead.owner')->withMax(['logs as lost_at' => fn ($q) => $q->where('event', 'lost')], 'created_at')->get()
            ->filter(fn ($d) => $d->lost_at && ($x = substr($d->lost_at, 0, 10)) >= $from && $x <= $to)->sortByDesc('lost_at')->values();
    }

    /** สายที่คนนั้นโทรเอง */
    public function calls(string $from, string $to, ?int $who): Builder
    {
        return Call::here()->valid()->whereDate('called_at', '>=', $from)->whereDate('called_at', '<=', $to)->when($who !== null, fn ($q) => $q->where('user_id', $who));
    }

    public function payments(?int $who): Builder
    {
        return DealPayment::whereHas('deal', fn ($d) => $d->here()->alive()->where('deals.status', '<>', 'lost')->when($who !== null, fn ($q) => $q->whereRelation('lead', 'owner_id', $who)));
    }

    /** @return array{n: int, v: int} */
    public function total(Builder $q): array
    {
        $r = (clone $q)->toBase()->selectRaw('count(*) n, coalesce(sum(value), 0) v')->first();

        return ['n' => (int) $r->n, 'v' => (int) $r->v];
    }

    /** @return array{amount: int, paid: int, n: int, full: int} งวดที่ครบกำหนดในช่วง */
    public function dueIn(string $from, string $to, ?int $who): array
    {
        $r = $this->payments($who)->whereDate('due_on', '>=', $from)->whereDate('due_on', '<=', $to)->toBase()->selectRaw('count(*) n, coalesce(sum(amount), 0) a, coalesce(sum(paid), 0) p, coalesce(sum(case when paid >= amount then 1 else 0 end), 0) f')->first();

        return ['amount' => (int) $r->a, 'paid' => (int) $r->p, 'n' => (int) $r->n, 'full' => (int) $r->f];
    }

    /** จุดติดของดีลที่กำลังขาย มากไปน้อย @return array<string, int> คีย์ว่าง = ไม่มีจุดติด */
    public function blockers(?int $who): array
    {
        return $this->deals($who)->selling()->toBase()->selectRaw("coalesce(blocker, '') b, count(*) n")->groupByRaw("coalesce(blocker, '')")->orderByDesc('n')->orderBy('b')->pluck('n', 'b')->map(fn ($n) => (int) $n)->all();
    }

    /** @return array<int, array{n: int, v: int}> ขั้น 1 ถึง 5 */
    public function stages(?int $who): array
    {
        $r = $this->deals($who)->selling()->toBase()->selectRaw('stage, count(*) n, coalesce(sum(value), 0) v')->groupBy('stage')->get()->keyBy('stage');

        return collect(range(1, Deal::CLOSED - 1))->mapWithKeys(fn ($s) => [$s => ['n' => (int) ($r[$s]->n ?? 0), 'v' => (int) ($r[$s]->v ?? 0)]])->all();
    }

    /* ---------------- ดีลและเงิน ---------------- */

    private function stageReport(string $from, string $to, ?int $who): array
    {
        $all = $this->deals($who)->selling()->with('lead.owner')->get();
        $per = $this->stages($who);
        $sum = ['n' => array_sum(array_column($per, 'n')), 'v' => array_sum(array_column($per, 'v'))];
        $wait = $this->total($this->deals($who)->where('status', 'open')->where('stage', Deal::CLOSED));
        $blank = $all->whereNull('value')->count();
        $rows = [];
        foreach ($per as $s => $x) {
            $g = $all->where('stage', $s);
            $rows[] = ['stage' => $s.'. '.Deal::STAGES[$s][0], '_url' => route('deals.index', ['stage' => $s] + $this->own($who)), 'n' => $x['n'], 'share' => $sum['n'] ? $x['n'] / $sum['n'] * 100 : null, 'v' => $x['v'], 'days' => $g->isEmpty() ? null : (int) round($g->avg(fn ($d) => $this->days($d->stage_at)))];
        }

        return [
            'kpis' => [
                ['label' => 'มูลค่าที่กำลังขาย', 'num' => Money::show($sum['v']), 'sub' => $sum['n'].' ดีล', 'icon' => 'briefcase', 'lead' => true],
                ['label' => 'เฉลี่ยต่อดีล', 'num' => $sum['n'] > $blank ? Money::show(intdiv($sum['v'], ($sum['n'] - $blank) * 100) * 100) : '-', 'sub' => 'เฉพาะที่ใส่มูลค่า', 'icon' => 'calculator', 'tint' => 'info'],
                ['label' => 'ปิดแล้วรอส่งมอบ', 'num' => $wait['n'], 'unit' => 'ดีล', 'sub' => Money::show($wait['v']), 'icon' => 'truck', 'tint' => 'success'],
            ],
            'chart' => $sum['n'] ? ['type' => 'seg', 'title' => 'จำนวนดีลแต่ละขั้น', 'items' => $this->stageItems($per), 'unit' => 'ดีล'] : null,
            'tables' => [
                ['cols' => ['stage' => ['ขั้น', 'text'], 'n' => ['ดีล', 'int'], 'share' => ['สัดส่วน', 'rate'], 'v' => ['มูลค่า', 'money'], 'days' => ['อยู่ขั้นนี้เฉลี่ย', 'days']], 'rows' => $rows, 'sum' => $sum['n'] ? $sum : [], 'end' => 'v'],
                ['title' => 'แยกตามผู้ดูแล', 'blank' => 'ยังไม่มีดีลที่กำลังขาย', 'cols' => ['who' => ['ผู้ดูแล', 'text'], 'n' => ['ดีล', 'int'], 'v' => ['มูลค่า', 'money']], 'rows' => $all->groupBy(fn ($d) => $d->lead->owner?->name ?? self::NOBODY)->map(fn ($g, $k) => ['who' => $k, 'n' => $g->count(), 'v' => (int) $g->sum('value')])->sortByDesc('v')->values()->all(), 'sum' => $sum, 'end' => 'v'],
            ],
            'note' => $blank ? 'มี '.$blank.' ดีลที่ยังไม่ใส่มูลค่า จำนวนนับรวม แต่ยอดเงินยังไม่รวม' : null,
        ];
    }

    public function stageItems(array $per): array
    {
        return collect($per)->map(fn ($x, $s) => ['label' => Deal::STAGES[$s][0], 'value' => $x['n']])->filter(fn ($x) => $x['value'] > 0)->values()->all();
    }

    private function wonReport(string $from, string $to, ?int $who): array
    {
        $won = $this->won($from, $to, $who)->with('lead.owner')->orderByDesc('closed_on')->orderByDesc('id')->get();
        $lost = $this->lost($from, $to, $who);
        $n = $won->count() + $lost->count();
        $v = (int) $won->sum('value');
        $row = fn (Deal $d) => ['deal' => $d->name, '_sub' => $d->lead->company, '_url' => route('deals.show', $d), 'v' => $d->value, 'who' => $d->lead->owner?->name ?? self::NOBODY];
        $why = $lost->groupBy('lost_reason')->map(fn ($g, $k) => ['why' => Deal::LOST[$k] ?? 'อื่น ๆ', 'n' => $g->count(), 'share' => $g->count() / $lost->count() * 100, 'v' => (int) $g->sum('value')])->sortByDesc('n')->values()->all();
        $months = $this->months($from, $to);
        $by = $won->groupBy(fn ($d) => $d->closed_on->format('Y-m'));

        return [
            'kpis' => [
                ['label' => 'ปิดได้', 'num' => Money::show($v), 'sub' => $won->count().' ดีล', 'icon' => 'trophy', 'lead' => true],
                ['label' => 'อัตราปิดได้', 'num' => $n ? number_format($won->count() / $n * 100, 1).'%' : '-', 'sub' => 'จาก '.$n.' ดีลที่รู้ผล', 'icon' => 'percent', 'tint' => 'success'],
                ['label' => 'ไม่ได้งาน', 'num' => $lost->count(), 'unit' => 'ดีล', 'sub' => Money::show((int) $lost->sum('value')), 'icon' => 'x-circle', 'tint' => 'danger'],
                ['label' => 'ใช้เวลาปิดเฉลี่ย', 'num' => $won->isEmpty() ? '-' : (int) round($won->avg(fn ($d) => max(0, $d->created_at->copy()->startOfDay()->diffInDays($d->closed_on)))), 'unit' => $won->isEmpty() ? null : 'วัน', 'sub' => 'ตั้งแต่เปิดดีล', 'icon' => 'stopwatch', 'tint' => 'info'],
            ],
            'chart' => $v && count($months) > 1 ? ['type' => 'bars', 'title' => 'มูลค่าที่ปิดได้รายเดือน', 'labels' => array_values($months), 'series' => [['name' => 'ปิดได้', 'values' => array_map(fn ($m) => (int) ($by->get($m)?->sum('value') ?? 0) / 100, array_keys($months))]], 'unit' => 'baht'] : null,
            'tables' => [
                ['title' => 'สาเหตุที่ไม่ได้งาน', 'blank' => 'ช่วงนี้ไม่มีดีลที่ไม่ได้งาน', 'cols' => ['why' => ['สาเหตุ', 'text'], 'n' => ['ดีล', 'int'], 'share' => ['สัดส่วน', 'rate'], 'v' => ['มูลค่า', 'money']], 'rows' => $why, 'sum' => ['n' => $lost->count(), 'v' => (int) $lost->sum('value')], 'end' => 'n'],
                ['title' => 'ดีลที่ปิดได้', 'blank' => 'ช่วงนี้ยังไม่มีดีลที่ปิดได้', 'cols' => ['deal' => ['ดีล', 'text'], 'on' => ['วันที่ปิด', 'date'], 'ref' => ['เลขอ้างอิง', 'text'], 'who' => ['ผู้ดูแล', 'text'], 'v' => ['มูลค่า', 'money']], 'rows' => $won->map(fn ($d) => $row($d) + ['on' => $d->closed_on, 'ref' => $d->close_ref])->all(), 'sum' => ['v' => $v], 'end' => 'v'],
                ['title' => 'ดีลที่ไม่ได้งาน', 'blank' => 'ไม่มี', 'cols' => ['deal' => ['ดีล', 'text'], 'on' => ['วันที่', 'date'], 'why' => ['สาเหตุ', 'text'], 'note' => ['รายละเอียด', 'text'], 'who' => ['ผู้ดูแล', 'text'], 'v' => ['มูลค่า', 'money']], 'rows' => $lost->map(fn ($d) => $row($d) + ['on' => Carbon::parse($d->lost_at), 'why' => Deal::LOST[$d->lost_reason] ?? 'อื่น ๆ', 'note' => $d->status_note])->all(), 'sum' => ['v' => (int) $lost->sum('value')], 'end' => 'v'],
            ],
            'note' => 'อัตราปิดได้นับเฉพาะดีลที่รู้ผลแล้วในช่วงนี้ ดีลที่ยังขายอยู่ไม่นับ',
        ];
    }

    private function stuckReport(string $from, string $to, ?int $who): array
    {
        $all = $this->deals($who)->selling()->with('lead.owner')->withCount(['activities as tasks' => fn ($q) => $q->open()])->get();
        $heard = Deal::heard($all);
        $n = $all->count();
        $quiet = $this->deals($who)->quiet()->count();
        $per = $this->blockers($who);
        $rows = $all->map(fn (Deal $d) => ['deal' => $d->name, '_sub' => $d->lead->company, '_url' => route('deals.show', $d), 'stage' => Deal::STAGES[$d->stage][0], 'days' => $this->days($d->stage_at), 'blocker' => Deal::BLOCKERS[$d->blocker] ?? null, 'silent' => $this->days($heard[$d->id]), 'next' => $d->tasks ? ($d->next_step ?: 'มีงานในปฏิทิน') : 'ไม่มีงานถัดไป', 'who' => $d->lead->owner?->name ?? self::NOBODY, 'v' => $d->value])->sortByDesc('days')->values()->all();

        return [
            'kpis' => [
                ['label' => 'อยู่ขั้นเดิมเกิน 30 วัน', 'num' => count(array_filter($rows, fn ($r) => $r['days'] > 30)), 'unit' => 'ดีล', 'sub' => 'จาก '.$n.' ดีลที่กำลังขาย', 'icon' => 'hourglass-split', 'lead' => true],
                ['label' => 'ลูกค้าเงียบ', 'num' => $quiet, 'unit' => 'ดีล', 'sub' => 'ไม่ได้คุยกันตั้งแต่ '.Deal::quietDays().' วัน', 'icon' => 'chat-dots', 'tint' => 'danger', 'url' => route('deals.index', ['k' => 'quiet'] + $this->own($who))],
                ['label' => 'ไม่มีงานถัดไป', 'num' => $this->deals($who)->idle()->count(), 'unit' => 'ดีล', 'sub' => 'รวมดีลที่รอส่งมอบ', 'icon' => 'calendar-x', 'tint' => 'warning', 'url' => route('deals.index', ['k' => 'idle'] + $this->own($who))],
            ],
            'chart' => $n ? ['type' => 'seg', 'title' => 'จุดที่ดีลติดอยู่', 'items' => collect($per)->map(fn ($c, $k) => ['label' => Deal::BLOCKERS[$k] ?? 'ไม่มีจุดติด', 'value' => $c])->values()->all(), 'unit' => 'ดีล'] : null,
            'tables' => [
                ['blank' => 'ยังไม่มีดีลที่กำลังขาย', 'cols' => ['deal' => ['ดีล', 'text'], 'stage' => ['ขั้น', 'text'], 'days' => ['อยู่ขั้นนี้', 'days'], 'blocker' => ['จุดติด', 'text'], 'silent' => ['คุยล่าสุดผ่านมา', 'days'], 'next' => ['งานถัดไป', 'text'], 'who' => ['ผู้ดูแล', 'text'], 'v' => ['มูลค่า', 'money']], 'rows' => $rows, 'sum' => ['v' => (int) $all->sum('value')], 'end' => 'days'],
            ],
            'note' => 'คุยล่าสุดนับสายที่ได้คุย สิ่งที่ลูกค้าบอก และนัดที่ทำเสร็จแล้ว อีเมลที่เราส่งไปและสายที่ไม่รับไม่นับ',
        ];
    }

    private function payReport(string $from, string $to, ?int $who): array
    {
        $x = $this->dueIn($from, $to, $who);
        $row = fn (DealPayment $p) => ['deal' => $p->deal->name, '_sub' => $p->deal->lead->company, '_url' => route('deals.show', $p->deal), 'label' => $p->label, 'on' => $p->due_on, 'a' => $p->amount, 'p' => $p->paid, 'left' => $p->amount - $p->paid, 'state' => Deal::PAID[$p->state()][0]];
        $get = fn (Builder $q) => $q->with('deal.lead')->orderBy('due_on')->orderBy('id')->get()->map($row)->all();
        $in = $get($this->payments($who)->whereDate('due_on', '>=', $from)->whereDate('due_on', '<=', $to));
        $old = $get($this->payments($who)->whereColumn('paid', '<', 'amount')->whereDate('due_on', '<', $from));
        $none = $get($this->payments($who)->whereColumn('paid', '<', 'amount')->whereNull('due_on'));
        $late = $this->payments($who)->whereColumn('paid', '<', 'amount')->whereDate('due_on', '<', today())->toBase()->selectRaw('count(*) n, coalesce(sum(amount - paid), 0) v')->first();
        $got = DealReceipt::whereNull('voided_at')->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)->whereIn('deal_payment_id', $this->payments($who)->select('deal_payments.id'))->toBase()->selectRaw('count(*) n, coalesce(sum(amount), 0) v')->first();
        $cols = ['deal' => ['ดีล', 'text'], 'label' => ['งวด', 'text'], 'on' => ['ครบกำหนด', 'date'], 'a' => ['ยอดงวด', 'money'], 'p' => ['รับแล้ว', 'money'], 'left' => ['ค้าง', 'money'], 'state' => ['สถานะ', 'text']];
        $sum = fn (array $r) => ['a' => array_sum(array_column($r, 'a')), 'p' => array_sum(array_column($r, 'p')), 'left' => array_sum(array_column($r, 'left'))];

        return [
            'kpis' => [
                ['label' => 'ครบกำหนดในช่วงนี้', 'num' => Money::show($x['amount']), 'sub' => 'รับครบแล้ว '.$x['full'].' จาก '.$x['n'].' งวด', 'icon' => 'calendar-check', 'lead' => true],
                ['label' => 'ค้างรับในช่วงนี้', 'num' => Money::show($x['amount'] - $x['paid']), 'icon' => 'hourglass-split', 'tint' => 'warning'],
                ['label' => 'รับเงินเข้าในช่วงนี้', 'num' => Money::show((int) $got->v), 'sub' => $got->n.' ครั้ง', 'icon' => 'cash-coin', 'tint' => 'success'],
                ['label' => 'เลยกำหนดทั้งหมด', 'num' => Money::show((int) $late->v), 'sub' => $late->n.' งวด ณ วันนี้', 'icon' => 'exclamation-circle', 'tint' => 'danger'],
            ],
            'tables' => array_values(array_filter([
                ['title' => 'งวดที่ครบกำหนดในช่วงนี้', 'blank' => 'ช่วงนี้ไม่มีงวดที่ครบกำหนด', 'cols' => $cols, 'rows' => $in, 'sum' => $sum($in), 'end' => 'left'],
                $old ? ['title' => 'ค้างมาจากก่อนช่วงนี้', 'cols' => $cols, 'rows' => $old, 'sum' => $sum($old), 'end' => 'left'] : null,
                $none ? ['title' => 'ยังไม่กำหนดวันครบกำหนด', 'cols' => array_diff_key($cols, ['on' => 1]), 'rows' => $none, 'sum' => $sum($none), 'end' => 'left'] : null,
            ])),
            'note' => 'ไม่รวมงวดของดีลที่ไม่ได้งาน เงินที่รับเข้านับตามวันที่รับจริง จึงอาจเป็นของงวดในช่วงอื่น',
        ];
    }

    /* ---------------- งานขายของทีม ---------------- */

    private function activityReport(string $from, string $to, ?int $who): array
    {
        $p = [];
        $put = function ($rows, string $k) use (&$p) {
            foreach ($rows as $id => $n) {
                $p[$id === '' ? 0 : $id][$k] = (int) $n;
            }
        };
        $reached = "sum(case when result <> 'noanswer' then 1 else 0 end)";
        $calls = $this->calls($from, $to, $who)->toBase()->selectRaw("user_id, count(*) n, $reached ok")->groupBy('user_id')->get();
        $put($calls->pluck('n', 'user_id'), 'calls');
        $put($calls->pluck('ok', 'user_id'), 'talked');
        $put(Email::here()->valid()->where('status', 'sent')->whereDate('sent_at', '>=', $from)->whereDate('sent_at', '<=', $to)->when($who !== null, fn ($q) => $q->where('sent_by', $who))->toBase()->selectRaw('sent_by, count(*) n')->groupBy('sent_by')->pluck('n', 'sent_by'), 'mails');
        $put(Activity::here()->where('status', 'done')->whereDate('actual_at', '>=', $from)->whereDate('actual_at', '<=', $to)->when($who !== null, fn ($q) => $q->where('done_by', $who))->toBase()->selectRaw('done_by, count(*) n')->groupBy('done_by')->pluck('n', 'done_by'), 'tasks');
        $owner = fn ($d) => (string) $d->lead->owner_id;
        $won = $this->won($from, $to, $who)->with('lead')->get()->groupBy($owner);
        $put($this->deals($who)->whereDate('deals.created_at', '>=', $from)->whereDate('deals.created_at', '<=', $to)->with('lead')->get()->groupBy($owner)->map->count(), 'open');
        $put($won->map->count(), 'won');
        $put($won->map(fn ($g) => $g->sum('value')), 'v');
        if ($who !== null) {
            $p[$who] ??= [];
        }
        $names = DB::table('users')->whereIn('id', array_keys($p))->pluck('name', 'id');
        $keys = ['calls', 'talked', 'mails', 'tasks', 'open', 'won', 'v'];
        $rows = [];
        foreach ($p as $id => $x) {
            $x += array_fill_keys($keys, 0);
            $rows[] = ['who' => $names[$id] ?? self::NOBODY, 'calls' => $x['calls'], 'talked' => $x['talked'], 'rate' => $x['calls'] ? $x['talked'] / $x['calls'] * 100 : null] + $x;
        }
        $rows = collect($rows)->sortBy([['calls', 'desc'], ['v', 'desc'], ['who', 'asc']])->values()->all();
        $sum = [];
        foreach ($keys as $k) {
            $sum[$k] = array_sum(array_column($rows, $k));
        }
        $sum['rate'] = $sum['calls'] ? $sum['talked'] / $sum['calls'] * 100 : null;
        $top = array_slice(array_filter($rows, fn ($r) => $r['calls'] > 0), 0, 12);

        return [
            'kpis' => [
                ['label' => 'โทรทั้งหมด', 'num' => $sum['calls'], 'unit' => 'สาย', 'sub' => 'ได้คุย '.$sum['talked'].' สาย', 'icon' => 'telephone', 'lead' => true],
                ['label' => 'โทรแล้วได้คุย', 'num' => $sum['rate'] === null ? '-' : number_format($sum['rate'], 1).'%', 'icon' => 'chat-dots', 'tint' => 'info'],
                ['label' => 'อีเมลที่ส่ง', 'num' => $sum['mails'], 'unit' => 'ฉบับ', 'icon' => 'envelope', 'tint' => 'primary'],
                ['label' => 'ปิดได้', 'num' => Money::show($sum['v']), 'sub' => $sum['won'].' ดีล', 'icon' => 'trophy', 'tint' => 'success'],
            ],
            'chart' => count($top) > 1 ? ['type' => 'bars', 'title' => 'จำนวนสายแต่ละคน', 'labels' => array_column($top, 'who'), 'series' => [['name' => 'โทร', 'values' => array_column($top, 'calls')], ['name' => 'ได้คุย', 'values' => array_column($top, 'talked')]], 'unit' => 'int'] : null,
            'tables' => [['blank' => 'ช่วงนี้ยังไม่มีกิจกรรม', 'cols' => ['who' => ['ชื่อ', 'text'], 'calls' => ['โทร', 'int'], 'talked' => ['ได้คุย', 'int'], 'rate' => ['ได้คุย (%)', 'rate'], 'mails' => ['อีเมล', 'int'], 'tasks' => ['งานเสร็จ', 'int'], 'open' => ['เปิดดีล', 'int'], 'won' => ['ปิดได้', 'int'], 'v' => ['มูลค่าที่ปิด', 'money']], 'rows' => $rows, 'sum' => $sum, 'end' => 'calls']],
            'note' => 'สาย อีเมล และงาน นับให้คนที่ทำจริง ส่วนดีลนับให้ผู้ดูแลลีดคนปัจจุบัน',
        ];
    }

    private function productReport(string $from, string $to, ?int $who): array
    {
        $p = [];
        $q = DB::table('call_product')->whereIn('call_id', $this->calls($from, $to, $who)->select('calls.id'))->selectRaw('product_id, interest, count(*) n')->groupBy('product_id', 'interest')->get();
        foreach ($q as $r) {
            $p[$r->product_id][$r->interest] = (int) $r->n;
        }
        $deal = fn (Builder $d) => DB::table('deal_product')->whereIn('deal_id', $d->select('deals.id'))->selectRaw('product_id, count(*) n')->groupBy('product_id')->pluck('n', 'product_id');
        foreach (['open' => $this->deals($who)->whereDate('deals.created_at', '>=', $from)->whereDate('deals.created_at', '<=', $to), 'won' => $this->won($from, $to, $who)] as $k => $d) {
            foreach ($deal($d) as $id => $n) {
                $p[$id][$k] = (int) $n;
            }
        }
        $names = Product::withTrashed()->with('vendor')->whereIn('id', array_keys($p))->get()->keyBy('id');
        $rows = [];
        foreach ($p as $id => $x) {
            $x += array_fill_keys([...array_keys(Call::INTEREST), 'open', 'won'], 0);
            $n = array_sum(array_intersect_key($x, Call::INTEREST));
            $ask = $n - $x['unasked'];
            $rows[] = ['product' => $names[$id]->name, '_sub' => $names[$id]->vendor->name, 'n' => $n, 'rate' => $ask ? ($x['high'] + $x['some']) / $ask * 100 : null] + $x;
        }
        $rows = collect($rows)->sortBy([['n', 'desc'], ['open', 'desc'], ['product', 'asc']])->values()->all();
        $sum = [];
        foreach (['n', ...array_keys(Call::INTEREST)] as $k) {
            $sum[$k] = array_sum(array_column($rows, $k));
        }
        $ask = $sum['n'] - $sum['unasked'];
        $sum['rate'] = $ask ? ($sum['high'] + $sum['some']) / $ask * 100 : null;
        $top = array_slice(array_filter($rows, fn ($r) => $r['n'] > 0), 0, 8);

        return [
            'kpis' => [
                ['label' => 'นำเสนอ', 'num' => $sum['n'], 'unit' => 'ครั้ง', 'sub' => count(array_filter($rows, fn ($r) => $r['n'] > 0)).' สินค้า', 'icon' => 'box-seam', 'lead' => true],
                ['label' => 'สนใจ', 'num' => $sum['rate'] === null ? '-' : number_format($sum['rate'], 1).'%', 'sub' => 'ของที่ถามแล้ว', 'icon' => 'emoji-smile', 'tint' => 'success'],
                ['label' => 'ไม่ได้สอบถาม', 'num' => $sum['unasked'], 'unit' => 'ครั้ง', 'sub' => 'คุยแล้วแต่ยังไม่รู้คำตอบ', 'icon' => 'question-circle', 'tint' => 'warning'],
            ],
            'chart' => count($top) > 1 ? ['type' => 'bars', 'title' => 'สินค้าที่นำเสนอบ่อย', 'labels' => array_map(fn ($r) => mb_strimwidth($r['product'], 0, 18, '..'), $top), 'series' => [['name' => 'นำเสนอ', 'values' => array_column($top, 'n')], ['name' => 'สนใจ', 'values' => array_map(fn ($r) => $r['high'] + $r['some'], $top)]], 'unit' => 'int'] : null,
            'tables' => [['blank' => 'ช่วงนี้ยังไม่มีการนำเสนอสินค้า', 'cols' => ['product' => ['สินค้า', 'text'], 'n' => ['นำเสนอ', 'int']] + array_map(fn ($i) => [$i[0], 'int'], Call::INTEREST) + ['rate' => ['สนใจ (%)', 'rate'], 'open' => ['เปิดดีล', 'int'], 'won' => ['ปิดได้', 'int']], 'rows' => $rows, 'sum' => $sum, 'end' => 'n']],
            'note' => 'ความสนใจคิดเฉพาะครั้งที่ถามลูกค้าแล้ว ดีล 1 รายการมีได้หลายสินค้า จึงไม่รวมยอดท้ายตาราง',
        ];
    }

    /* ---------------- ลีดและข้อมูลส่วนบุคคล ---------------- */

    private function sourceReport(string $from, string $to, ?int $who): array
    {
        $leads = Lead::here()->when($who !== null, fn ($q) => $q->where('owner_id', $who))->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->with(['deals' => fn ($q) => $q->select('id', 'lead_id', 'stage', 'status', 'value')])->get(['id', 'source', 'touched_at']);
        $closed = fn ($l) => $l->deals->filter(fn ($d) => $d->stage >= Deal::CLOSED && $d->status !== 'lost');
        $rows = $leads->groupBy(fn ($l) => isset(Lead::SOURCES[$l->source]) ? $l->source : '')->map(function ($g, $k) use ($closed) {
            $won = $g->filter(fn ($l) => $closed($l)->isNotEmpty());

            return ['source' => Lead::SOURCES[$k] ?? 'ยังไม่ใส่', 'n' => $g->count(), 'touch' => $g->whereNotNull('touched_at')->count(), 'deal' => $g->filter(fn ($l) => $l->deals->isNotEmpty())->count(), 'won' => $won->count(), 'rate' => $won->count() / $g->count() * 100, 'v' => (int) $won->sum(fn ($l) => $closed($l)->sum('value'))];
        })->sortByDesc('n')->values()->all();
        $sum = [];
        foreach (['n', 'touch', 'deal', 'won', 'v'] as $k) {
            $sum[$k] = array_sum(array_column($rows, $k));
        }
        $sum['rate'] = $sum['n'] ? $sum['won'] / $sum['n'] * 100 : null;
        $best = collect($rows)->where('won', '>', 0)->sortByDesc('rate')->first();

        return [
            'kpis' => [
                ['label' => 'ลีดที่เพิ่มในช่วงนี้', 'num' => $sum['n'], 'unit' => 'ราย', 'sub' => 'ติดต่อแล้ว '.$sum['touch'].' ราย', 'icon' => 'building', 'lead' => true],
                ['label' => 'เปิดดีลแล้ว', 'num' => $sum['deal'], 'unit' => 'ราย', 'icon' => 'briefcase', 'tint' => 'info'],
                ['label' => 'ปิดได้', 'num' => Money::show($sum['v']), 'sub' => $sum['won'].' ราย', 'icon' => 'trophy', 'tint' => 'success'],
                ['label' => 'ทางที่ปิดได้ดีสุด', 'num' => $best['source'] ?? '-', 'sub' => $best ? number_format($best['rate'], 1).'% ของลีดที่ได้มา' : 'ยังไม่มีลีดที่ปิดได้', 'icon' => 'signpost-split', 'tint' => 'warning'],
            ],
            'chart' => $rows ? ['type' => 'seg', 'title' => 'ลีดมาจากไหน', 'items' => array_map(fn ($r) => ['label' => $r['source'], 'value' => $r['n']], $rows), 'unit' => 'ราย'] : null,
            'tables' => [['blank' => 'ช่วงนี้ไม่มีลีดใหม่', 'cols' => ['source' => ['แหล่งที่มา', 'text'], 'n' => ['ลีด', 'int'], 'touch' => ['ติดต่อแล้ว', 'int'], 'deal' => ['เปิดดีล', 'int'], 'won' => ['ปิดได้', 'int'], 'rate' => ['ปิดได้ (%)', 'rate'], 'v' => ['มูลค่า', 'money']], 'rows' => $rows, 'sum' => $sum, 'end' => 'n']],
            'note' => 'นับลีดที่เพิ่มในช่วงนี้ ผลการขายนับจนถึงวันนี้',
        ];
    }

    private function dncReport(string $from, string $to, ?int $who): array
    {
        $ev = DncEvent::here()->when($who !== null, fn ($q) => $q->whereHas('lead', fn ($l) => $l->withTrashed()->where('owner_id', $who)))->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->with('lead')->latest('id')->get();
        $wait = Contact::here()->uninformed()->when($who !== null, fn ($q) => $q->whereRelation('lead', 'owner_id', $who))->with('lead.owner')->orderBy('got_on')->orderBy('id')->limit(2000)->get();
        $late = $wait->filter(fn ($c) => $c->informBy()->lt(today()))->count();

        return [
            'kpis' => [
                ['label' => 'คำขอในช่วงนี้', 'num' => $ev->count(), 'unit' => 'ครั้ง', 'sub' => 'ยกเลิกภายหลัง '.$ev->whereNotNull('lifted_at')->count().' ครั้ง', 'icon' => 'slash-circle', 'lead' => true],
                ['label' => 'คัดค้านการใช้ข้อมูล', 'num' => $ev->where('reason', 'object')->count(), 'unit' => 'ครั้ง', 'icon' => 'shield-exclamation', 'tint' => 'warning'],
                ['label' => 'ยังไม่ได้แจ้งเจ้าของข้อมูล', 'num' => $wait->count(), 'unit' => 'คน', 'sub' => 'เลย '.Privacy::DAYS.' วันแล้ว '.$late.' คน', 'icon' => 'envelope-paper', 'tint' => $late ? 'danger' : 'info', 'url' => route('leads.index', ['k' => 'inform'] + $this->own($who))],
            ],
            'tables' => [
                ['title' => 'บันทึกห้ามติดต่อ', 'blank' => 'ช่วงนี้ไม่มีคำขอ', 'cols' => ['label' => ['รายการ', 'text'], 'on' => ['วันที่', 'date'], 'reason' => ['เหตุผล', 'text'], 'by' => ['บันทึกโดย', 'text'], 'state' => ['สถานะ', 'text'], 'lift' => ['วันที่ยกเลิก', 'date'], 'why' => ['เหตุผลที่ยกเลิก', 'text']], 'rows' => $ev->map(fn (DncEvent $e) => ['label' => $e->label, '_sub' => $e->lead && $e->lead->company !== $e->label ? $e->lead->company : null, 'on' => $e->created_at, 'reason' => DncEvent::REASONS[$e->reason] ?? 'อื่น ๆ', 'by' => $e->created_name, 'state' => $e->lifted_at ? 'ยกเลิกแล้ว' : 'ห้ามอยู่', 'lift' => $e->lifted_at, 'why' => $e->lift_reason])->all(), 'sum' => []],
                ['title' => 'ผู้ติดต่อที่ยังไม่ได้แจ้ง ณ วันนี้', 'blank' => 'แจ้งครบทุกคนแล้ว', 'cols' => ['name' => ['ชื่อ', 'text'], 'got' => ['ได้ข้อมูลมาเมื่อ', 'date'], 'by' => ['ต้องแจ้งภายใน', 'date'], 'left' => ['เหลือ', 'days'], 'who' => ['ผู้ดูแล', 'text']], 'rows' => $wait->map(fn (Contact $c) => ['name' => $c->name, '_sub' => $c->lead->company, '_url' => route('leads.show', $c->lead_id), 'got' => $c->got_on, 'by' => $c->informBy(), 'left' => (int) today()->diffInDays($c->informBy()->startOfDay(), false), 'who' => $c->lead->owner?->name ?? self::NOBODY])->all(), 'sum' => []],
            ],
            'note' => 'เบอร์และอีเมลที่ถูกห้ามไม่แสดงในรายงานนี้',
        ];
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    /** @return array<string, int> เงื่อนไขผู้ดูแลสำหรับลิงก์ไปหน้ารายการ */
    public function own(?int $who): array
    {
        return $who === null ? [] : ['owner' => $who];
    }

    private function days($d): int
    {
        return max(0, (int) $d->copy()->startOfDay()->diffInDays(today()));
    }

    /** @return array<string, string> 2026-12 => ธ.ค. 69 */
    private function months(string $from, string $to): array
    {
        $out = [];
        for ($d = Carbon::parse($from)->startOfMonth(), $e = Carbon::parse($to); $d->lte($e); $d->addMonthNoOverflow()) {
            $out[$d->format('Y-m')] = mb_substr($x = Ui::date($d), mb_strpos($x, ' ') + 1);
        }

        return $out;
    }
}
