<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use App\Support\Notify\Topics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** โครงการขาย 1 เรื่องของลีด ขั้นเปลี่ยนที่ DealService::move() ที่เดียว */
class Deal extends Model
{
    use InWorkspace, SoftDeletes;

    /** ขั้นที่ถือว่าปิดการขายแล้ว ก่อนหน้านี้คือกำลังขาย */
    public const CLOSED = 6;

    /** ขั้น => [ชื่อ, ย้ายเข้าได้เมื่อมีอะไร] */
    public const STAGES = [
        1 => ['คัดกรอง', 'ชื่อดีลและสินค้าที่ลูกค้าสนใจ'],
        2 => ['ค้นหาโจทย์', 'สายที่ลูกค้าบอกว่าสนใจ และยอมให้คุยต่อ'],
        3 => ['เสนอแนวทาง', 'ลูกค้ายืนยันปัญหา และบอกว่าใครเกี่ยวข้อง'],
        4 => ['ตรวจและต่อรอง', 'วันที่ส่งข้อเสนอและเอกสารที่ส่ง'],
        5 => ['ตกลงซื้อ', 'คำตอบตกลงจากผู้ตัดสินใจ พร้อมวันและช่องทาง'],
        6 => ['ปิดการขาย', 'เลขใบสั่งซื้อหรือสัญญา และวันที่ยืนยัน'],
        7 => ['ส่งมอบแล้ว', 'วันส่งมอบจริงและชื่อผู้รับมอบ'],
    ];

    /** ความพร้อมก่อนปิดการขาย => [ชื่อ, คำถามช่วยจำ] */
    public const CHECKS = [
        'problem' => ['ปัญหาที่ต้องการแก้', 'ตอนนี้ติดเรื่องอะไรมากที่สุด'],
        'impact' => ['ผลกระทบที่ลูกค้าบอกเอง', 'เกิดบ่อยแค่ไหน เสียหายเท่าไร'],
        'decider' => ['ผู้ตัดสินใจ', 'ใครเป็นคนอนุมัติคนสุดท้าย'],
        'users' => ['ผู้ใช้งานและผู้ตรวจ', 'ใครใช้จริง และใครต้องตรวจก่อน'],
        'budget' => ['งบประมาณ', 'ตั้งงบไว้เท่าไร อยู่ในปีงบไหน'],
        'criteria' => ['ข้อกำหนดและเกณฑ์ผ่าน', 'ต้องทำอะไรได้บ้างถึงจะผ่าน'],
        'buying' => ['ขั้นตอนจัดซื้อ', 'ต้องเทียบราคากี่เจ้า ใช้เอกสารอะไร'],
        'timing' => ['กำหนดเวลาที่ต้องการ', 'ต้องใช้งานจริงเมื่อไร เพราะอะไร'],
        'options' => ['ทางเลือกอื่นที่เทียบอยู่', 'กำลังดูเจ้าไหนอีก หรือจะทำเอง'],
    ];

    public const STATES = ['none' => ['ยังไม่ถาม', 'muted', 'dash-circle'], 'guess' => ['สันนิษฐาน', 'warning', 'question-circle'], 'waiting' => ['รอคำตอบ', 'info', 'hourglass-split'], 'ok' => ['ลูกค้ายืนยัน', 'success', 'check-circle']];

    public const BLOCKERS = ['tech' => 'รอทีมเทคนิคตรวจ', 'price' => 'กำลังเทียบราคา', 'decider' => 'ยังไม่เจอผู้ตัดสินใจ', 'budget' => 'รออนุมัติงบ', 'docs' => 'รอเอกสารจากเรา', 'contract' => 'ติดสัญญากับเจ้าเดิม', 'legal' => 'รอจัดซื้อหรือฝ่ายกฎหมาย', 'silent' => 'ลูกค้าเงียบ'];

    public const LOST = ['price' => 'ราคาสูงกว่างบ', 'rival' => 'เลือกเจ้าอื่น', 'nofit' => 'ระบบไม่ตรงความต้องการ', 'budget' => 'งบไม่ผ่าน', 'timing' => 'เลื่อนไม่มีกำหนด', 'silent' => 'ติดต่อไม่ได้', 'stop' => 'ห้ามติดต่อ', 'other' => 'อื่น ๆ'];

    public const PAID = ['none' => ['ยังไม่ตั้งงวด', 'muted'], 'wait' => ['รอชำระ', 'warning'], 'part' => ['ชำระบางส่วน', 'info'], 'full' => ['ชำระครบ', 'success']];

    protected $fillable = ['workspace_id', 'lead_id', 'name', 'value', 'stage', 'stage_at', 'status', 'paused_until', 'lost_reason', 'status_note', 'close_ref', 'closed_on', 'delivered_on', 'received_by', 'plan_no', 'blocker', 'next_step', 'assignee_id', 'review_at', 'ready', 'created_by'];

    protected $attributes = ['stage' => 1, 'status' => 'open', 'plan_no' => 0, 'ready' => 0, 'name' => '', 'value' => null, 'blocker' => null, 'next_step' => null, 'assignee_id' => null, 'review_at' => null, 'close_ref' => null, 'closed_on' => null, 'delivered_on' => null, 'received_by' => null, 'paused_until' => null, 'lost_reason' => null, 'status_note' => null];

    protected $casts = ['value' => 'integer', 'stage' => 'integer', 'ready' => 'integer', 'plan_no' => 'integer', 'stage_at' => 'datetime', 'paused_until' => 'date', 'closed_on' => 'date', 'delivered_on' => 'date', 'review_at' => 'datetime'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'deal_product')->withTrashed();
    }

    public function plans(): HasMany
    {
        return $this->hasMany(DealPlan::class)->orderByDesc('no');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(DealCheck::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DealStageLog::class)->orderByDesc('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DealPayment::class)->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->orderBy('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /** ดีลที่ลีดยังอยู่ */
    public function scopeAlive(Builder $q): void
    {
        $q->whereHas('lead', fn ($l) => $l->whereNull('leads.deleted_at'));
    }

    /** กำลังขาย: ยังไม่พัก ไม่แพ้ และยังไม่ปิดการขาย */
    public function scopeSelling(Builder $q): void
    {
        $q->where('deals.status', 'open')->where('deals.stage', '<', self::CLOSED);
    }

    /** ยังไม่ส่งมอบ แต่ไม่มีงานค้างในปฏิทินเลย */
    public function scopeIdle(Builder $q): void
    {
        $q->where('deals.status', 'open')->where('deals.stage', '<', 7)->whereDoesntHave('activities', fn ($a) => $a->open());
    }

    /** จำนวนวันที่ถือว่าลูกค้าเงียบ ตั้งที่หน้าแจ้งเตือนที่เดียว */
    public static function quietDays(): int
    {
        return max(1, Topics::rule('quiet')['days'][0] ?? 14);
    }

    /** กำลังขาย แต่ไม่ได้คุยกับลูกค้ามาครบ $days วัน ใช้เกณฑ์เดียวกับ heard() */
    public function scopeQuiet(Builder $q, ?int $days = null): void
    {
        $cut = today()->subDays(($days ?? self::quietDays()) - 1)->toDateString();
        $q->selling()->where('deals.created_at', '<', $cut);
        foreach (self::voices() as [$table, $col, $where]) {
            $q->whereNotExists(fn ($s) => $s->from($table)->selectRaw('1')->whereColumn($table.'.lead_id', 'deals.lead_id')->tap($where)->where($table.'.'.$col, '>=', $cut));
        }
    }

    /** ครั้งล่าสุดที่ได้ยินจากลูกค้าจริง ไม่เคยคุยใช้วันเปิดดีล @return array<int, Carbon> เลขดีล => เวลา */
    public static function heard(Collection $deals): array
    {
        $last = [];
        foreach (self::voices() as [$table, $col, $where]) {
            foreach (DB::table($table)->whereIn('lead_id', $deals->pluck('lead_id')->unique())->tap($where)->selectRaw("lead_id, max($col) t")->groupBy('lead_id')->pluck('t', 'lead_id') as $id => $t) {
                $last[$id] = max($last[$id] ?? '', (string) $t);
            }
        }

        return $deals->mapWithKeys(fn ($d) => [$d->id => Carbon::parse(max($last[$d->lead_id] ?? '', $d->created_at->toDateTimeString()))])->all();
    }

    /** ที่ที่ได้ยินเสียงลูกค้า: สายที่ได้คุย สิ่งที่ลูกค้าบอก และนัดที่เจอกันแล้ว */
    private static function voices(): array
    {
        return [
            ['calls', 'called_at', fn ($q) => $q->whereNull('calls.voided_at')->where('calls.result', '<>', 'noanswer')],
            ['facts', 'happened_on', fn ($q) => $q->where('facts.kind', 'customer')->whereNotNull('facts.happened_on')],
            ['activities', 'actual_at', fn ($q) => $q->where('activities.status', 'done')->whereIn('activities.type', ['meet', 'demo'])->whereNotNull('activities.actual_at')],
        ];
    }

    public function running(): bool
    {
        return $this->status === 'open' && $this->stage < 7;
    }

    /** ใช้หลังโหลด payments แล้ว คำนวณจากยอดที่รับจริง ไม่มีช่องให้ตั้งเอง */
    public function payState(): string
    {
        $all = (int) $this->payments->sum('amount');
        $got = (int) $this->payments->sum('paid');

        return match (true) {
            $all === 0 => 'none', $got === 0 => 'wait', $got < $all => 'part', default => 'full',
        };
    }
}
