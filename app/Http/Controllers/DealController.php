<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AiRun;
use App\Models\Call;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\DealReceipt;
use App\Models\Fact;
use App\Models\Lead;
use App\Models\Product;
use App\Services\Audit;
use App\Services\CalendarService;
use App\Services\DealService;
use App\Services\Playbook\Playbook;
use App\Services\WorkspaceContext;
use App\Support\Money;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** ดีล ดูได้ทั้งทีม แก้ได้เฉพาะคนที่แก้ลีดนั้นได้ ทีมสนับสนุนเปิดดูเฉพาะดีลที่มีงานของตัวเอง */
class DealController extends Controller
{
    public function __construct(private DealService $deals, private CalendarService $calendar, private Audit $audit, private WorkspaceContext $ctx, private Playbook $book) {}

    public function index(Request $request)
    {
        $q = Ui::q('q');
        $status = Ui::q('status');
        $stage = (int) Ui::q('stage');
        $k = Ui::q('k');
        $all = fn () => Deal::here()->alive();
        $rows = $all()->with('lead.owner', 'assignee', 'products', 'payments')
            ->when($status === '', fn ($x) => $x->where('status', 'open')->when(! $stage && $k !== 'due', fn ($y) => $y->where('stage', '<', 7)))->when(in_array($status, ['paused', 'lost'], true), fn ($x) => $x->where('status', $status))
            ->when(isset(Deal::STAGES[$stage]), fn ($x) => $x->where('stage', $stage))->when(isset(Deal::BLOCKERS[Ui::q('blocker')]), fn ($x) => $x->where('blocker', Ui::q('blocker')))
            ->when(ctype_digit(Ui::q('owner')), fn ($x) => $x->whereRelation('lead', 'owner_id', (int) Ui::q('owner')))
            ->when($k === 'due', fn ($x) => $x->whereHas('payments', fn ($p) => $p->whereColumn('paid', '<', 'amount')->whereDate('due_on', '<=', today()->addDays(3))))
            ->when($k === 'idle', fn ($x) => $x->idle())->when($k === 'quiet', fn ($x) => $x->quiet())->when($k === 'selling', fn ($x) => $x->selling())
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', Ui::like($q))->orWhere('close_ref', 'like', Ui::like($q))->orWhereHas('lead', fn ($l) => $l->where('company', 'like', Ui::like($q)))->orWhereHas('products', fn ($p) => $p->where('products.name', 'like', Ui::like($q)))));
        $rows = Ui::sort($rows, ['name' => 'name', 'value' => 'value', 'stage' => 'stage', 'ready' => 'ready', 'review' => 'review_at'], 'stage')->orderByDesc('id')->paginate(Ui::perPage());

        return view('deals.index', ['rows' => $rows, 'me' => $request->user()->id, 'owners' => DB::table('users')->whereIn('id', Lead::here()->has('deals')->select('owner_id'))->orderBy('name')->pluck('name', 'id')->all(),
            'per' => $all()->where('status', 'open')->toBase()->selectRaw('stage, count(*) n, coalesce(sum(value), 0) v')->groupBy('stage')->get()->keyBy('stage'), 'any' => $all()->exists()]);
    }

    public function panel(int $deal)
    {
        $d = $this->find($deal)->load('payments', 'products.vendor');

        return view('deals.panel', ['d' => $d, 'can' => $d->lead->editableBy(auth()->user()), 'task' => $d->activities()->open()->with('assignee')->orderBy('starts_at')->first()]);
    }

    public function show(int $deal)
    {
        $d = $this->find($deal)->load('products.vendor', 'payments.receipts.author', 'checks.fact.source', 'logs.user', 'assignee');
        $see = auth()->user()->can(Permissions::LEADS);

        return view('deals.show', ['d' => $d, 'l' => $d->lead, 'see' => $see, 'book' => $this->book->live(), 'run' => $see ? AiRun::where('deal_id', $d->id)->where('job', 'deal')->where('status', 'done')->where(fn ($q) => $q->whereNull('verdict')->orWhere('verdict', '<>', 'bad'))->with('facts')->latest('id')->first() : null, 'can' => $see && $d->lead->editableBy(auth()->user()), 'checks' => $d->checks->keyBy('item'), 'plan' => $d->plans()->with('author', 'assignee')->first(),
            'tasks' => $d->activities()->open()->with('assignee', 'lead', 'deal')->orderBy('starts_at')->limit(10)->get()->concat($d->activities()->whereNotIn('status', Activity::OPEN)->with('assignee', 'lead', 'deal')->orderByDesc('starts_at')->limit(5)->get()),
            'facts' => $see ? $d->lead->facts()->live()->where('kind', 'customer')->get() : collect(), 'names' => $see ? $d->lead->contacts()->pluck('name')->all() : []]);
    }

    public function create(int $lead)
    {
        $l = $this->ready($lead);

        return view('deals.form', ['l' => $l, 'd' => new Deal, 'products' => $this->products([]), 'has' => $l->products()->whereNull('products.deleted_at')->pluck('products.id')->all()]);
    }

    public function store(Request $request, int $lead)
    {
        $l = $this->ready($lead);
        [$v, $p] = $this->read($request);

        return Ui::done('เปิดดีลแล้ว', to: route('deals.show', $this->deals->open($v + ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id], $p)));
    }

    public function edit(int $deal)
    {
        $d = $this->editable($deal)->load('products');

        return view('deals.form', ['l' => $d->lead, 'd' => $d, 'products' => $this->products($d->products->modelKeys()), 'has' => $d->products->modelKeys()]);
    }

    public function update(Request $request, int $deal)
    {
        $d = $this->editable($deal);
        [$v, $p] = $this->read($request, $d);
        $before = $d->getAttributes();
        $d->update($v);
        $x = $d->products()->sync($p);
        $diff = $this->audit->diff($d, $before);
        if (isset($diff['value'])) {
            $diff['value'] = ['old' => Money::show($diff['value']['old']), 'new' => Money::show($diff['value']['new'])];
        }
        if ($diff || array_filter($x)) {
            $this->deals->say('deal.update', $d, 'แก้ข้อมูลดีล '.$d->name, $diff);
        }

        return Ui::done('บันทึกแล้ว', to: route('deals.show', $d));
    }

    /** เปิดผิดลบได้ตอนยังไม่มีอะไรเกิดขึ้น หลังจากนั้นใช้ ไม่ได้งาน */
    public function destroy(int $deal)
    {
        $d = $this->editable($deal);
        if ($d->stage > 1 || $d->plan_no > 0 || $d->status !== 'open' || $d->payments()->exists()) {
            return Ui::fail('ดีลนี้มีประวัติแล้ว ลบไม่ได้ ใช้ปุ่มไม่ได้งานแทน');
        }
        $d->delete();
        $this->calendar->sync($d->lead_id);
        $this->deals->say('deal.delete', $d, 'ลบดีล '.$d->name);

        return Ui::done('ลบดีลแล้ว', undo: route('deals.restore', $d->id), to: route('leads.show', $d->lead_id));
    }

    public function restore(int $deal)
    {
        $d = Deal::here()->onlyTrashed()->with('lead')->findOrFail($deal);
        abort_unless($d->lead->editableBy(auth()->user()), 403);
        $d->restore();
        $this->deals->say('deal.restore', $d, 'กู้คืนดีล '.$d->name);

        return Ui::done('กู้คืนดีลแล้ว');
    }

    /* ---------------- ขั้นและสถานะ ---------------- */

    public function stage(int $deal)
    {
        $d = $this->editable($deal);
        if ($d->status !== 'open') {
            return redirect()->route('deals.show', $d)->with('error', 'ดีลนี้พักหรือปิดไปแล้ว เปิดทำต่อก่อน');
        }
        $to = (int) Ui::q('to');
        $to = isset(Deal::STAGES[$to]) && $to !== $d->stage ? $to : ($d->stage === 7 ? 6 : $d->stage + 1);

        return view('deals.stage', ['d' => $d, 'l' => $d->lead->load('contacts'), 'to' => $to, 'need' => $this->deals->between($d, $to), 'miss' => $this->deals->missingForOffer($d),
            'calls' => Call::valid()->where('lead_id', $d->lead_id)->whereIn('result', ['talked', 'callback'])->orderByDesc('called_at')->limit(30)->get()]);
    }

    public function move(Request $request, int $deal)
    {
        $d = $this->editable($deal);
        $to = (int) $request->validate(['to' => ['required', 'integer', 'between:1,7'], 'from' => ['required', 'integer']])['to'];
        if ($d->status !== 'open' || $to === $d->stage || (int) $request->input('from') !== $d->stage) {
            throw ValidationException::withMessages(['to' => 'ขั้นของดีลนี้เปลี่ยนไปแล้ว รีเฟรชหน้าแล้วดูอีกครั้ง']);
        }
        $past = ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'];
        $in = $request->validate(['reason' => [Rule::requiredIf($to < $d->stage), 'nullable', 'string', 'max:500'], 'call_id' => ['nullable', 'integer'], 'agree' => ['nullable', 'string', 'max:500'], 'offer_on' => $past, 'offer_docs' => ['nullable', 'string', 'max:500'], 'agree_by' => ['nullable', 'string', 'max:160'], 'agree_on' => $past, 'agree_via' => ['nullable', Rule::in(array_keys(Contact::VIA))],
            'close_ref' => ['nullable', 'string', 'max:120'], 'closed_on' => $past, 'delivered_on' => $past, 'received_by' => ['nullable', 'string', 'max:160']], ['before_or_equal' => 'ใส่วันที่เกิดขึ้นจริง ไม่ใช่วันในอนาคต'], ['reason' => 'เหตุผลที่ถอยขั้น']);
        $this->deals->move($d, $to, $in);

        return Ui::done('ย้ายไปขั้น'.Deal::STAGES[$to][0].'แล้ว', to: route('deals.show', $d));
    }

    public function pause(Request $request, int $deal)
    {
        $d = $this->editable($deal);
        abort_unless($d->running(), 409, 'ดีลนี้พักไม่ได้');
        $v = $request->validate(['paused_until' => ['required', 'date_format:Y-m-d', 'after:today'], 'note' => ['nullable', 'string', 'max:500']], ['paused_until.after' => 'วันที่จะกลับมาต้องเป็นวันหลังจากนี้'], ['paused_until' => 'วันที่จะกลับมา']);
        $this->deals->pause($d, $v['paused_until'], $v['note'] ?? null);

        return Ui::done('พักดีลแล้ว ระบบเตือนเมื่อถึงวัน');
    }

    public function lose(Request $request, int $deal)
    {
        $d = $this->editable($deal);
        abort_unless($d->status !== 'lost' && $d->stage < 6, 409, 'ปิดการขายแล้ว ถอยขั้นก่อนถ้าถูกยกเลิก');
        $v = $request->validate(['lost_reason' => ['required', Rule::in(array_keys(Deal::LOST))], 'note' => ['nullable', 'required_if:lost_reason,other', 'string', 'max:500']], ['note.required_if' => 'อธิบายสาเหตุสั้น ๆ'], ['lost_reason' => 'สาเหตุ']);
        $this->deals->lose($d, $v['lost_reason'], $v['note'] ?? null);

        return Ui::done('บันทึกแล้ว งานค้างของดีลนี้ถูกยกเลิก');
    }

    public function resume(Request $request, int $deal)
    {
        $d = $this->editable($deal);
        abort_if($d->status === 'open', 409, 'ดีลนี้ทำอยู่แล้ว');
        $v = $request->validate(['note' => [$d->status === 'lost' ? 'required' : 'nullable', 'string', 'max:500']], [], ['note' => 'เหตุผล']);
        $this->deals->resume($d, $v['note'] ?? null);

        return Ui::done('กลับมาทำต่อแล้ว วางแผนงานถัดไปได้เลย');
    }

    /* ---------------- ความพร้อมและแผน ---------------- */

    public function check(Request $request, int $deal, string $item)
    {
        $d = $this->editable($deal);
        $ok = $request->input('state') === 'ok';
        $new = $ok && $request->input('fact_id') === 'new';
        $v = $request->validate([
            'state' => ['required', Rule::in(array_keys(Deal::STATES))], 'text' => ['nullable', Rule::requiredIf($new || $request->input('state') === 'guess'), 'string', 'max:500'], 'fact_id' => ['nullable', Rule::requiredIf($ok)],
            'said_by' => ['nullable', Rule::requiredIf($new), 'string', 'max:160'], 'said_via' => ['nullable', Rule::requiredIf($new), Rule::in(array_keys(Fact::VIA))], 'happened_on' => ['nullable', Rule::requiredIf($new), 'date_format:Y-m-d', 'before_or_equal:today'],
        ], ['fact_id.required' => 'เลือกหลักฐานที่ลูกค้ายืนยัน'], ['text' => 'สิ่งที่รู้', 'said_by' => 'คนที่พูด', 'said_via' => 'ช่องทาง', 'happened_on' => 'วันที่พูด']);
        $fact = null;
        if ($ok && ! $new) {
            $fact = Fact::live()->where('lead_id', $d->lead_id)->where('kind', 'customer')->find((int) $v['fact_id']) ?? throw ValidationException::withMessages(['fact_id' => 'หลักฐานนี้ใช้ไม่ได้แล้ว เลือกใหม่']);
        }
        $this->deals->check($d, $item, $v['state'], $v['text'] ?? ($fact ? mb_substr($fact->text, 0, 500) : null), $fact?->id, $new ? array_intersect_key($v, array_flip(['said_by', 'said_via', 'happened_on'])) : null);

        return Ui::done('บันทึก'.Deal::CHECKS[$item][0].'แล้ว');
    }

    public function plan(int $deal)
    {
        $d = $this->editable($deal);
        if ($d->status !== 'open') {
            return redirect()->route('deals.show', $d)->with('error', 'ดีลนี้พักหรือปิดไปแล้ว เปิดทำต่อก่อน');
        }

        // กดมาจากคำแนะนำ AI: ใส่เป็นค่าเริ่มต้นของฟอร์ม ยังไม่บันทึก
        $r = ctype_digit(Ui::q('ai')) ? AiRun::where('deal_id', $d->id)->where('job', 'deal')->where('status', 'done')->find((int) Ui::q('ai')) : null;

        return view('deals.plan', ['ai' => $r, 'd' => $d, 'p' => $d->plans()->first(), 'base' => $d->plan_no, 'theirs' => null, 'people' => $this->calendar->people(), 'book' => $this->book->live()]);
    }

    public function savePlan(Request $request, int $deal)
    {
        $d = $this->editable($deal);
        abort_unless($d->status === 'open', 409, 'ดีลนี้พักหรือปิดไปแล้ว');
        $v = $request->validate([
            'base' => ['required', 'integer', 'min:0'], 'ai_run_id' => ['nullable', 'integer', Rule::exists('ai_runs', 'id')->where('deal_id', $d->id)], 'playbook_no' => ['nullable', 'integer', Rule::exists('playbook_versions', 'no')->where('workspace_id', $d->workspace_id)->where(fn ($q) => $q->where('no', '>', 0))], 'blocker' => ['nullable', Rule::in(array_keys(Deal::BLOCKERS))], 'approach' => ['nullable', 'string', 'max:3000'], 'next_step' => ['required', 'string', 'max:300'], 'next_type' => ['required', Rule::in(array_keys(Activity::TYPES))],
            'assignee_id' => ['required', Rule::in(array_keys($this->calendar->people()))], 'review_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], 'review_time' => ['nullable', 'date_format:H:i'], 'note' => ['nullable', 'string', 'max:3000'],
        ], ['review_on.after_or_equal' => 'วันทบทวนต้องเป็นวันนี้หรือหลังจากนี้', 'review_time.date_format' => 'ใส่เวลาแบบ 14:30'], ['next_step' => 'งานถัดไป', 'next_type' => 'ชนิดงาน', 'assignee_id' => 'ผู้รับผิดชอบ', 'review_on' => 'วันทบทวน']);
        $this->calendar->guard($v['next_type'], $d->lead, null, 'next_type');
        $theirs = $this->deals->plan($d, (int) $v['base'], ['blocker' => $v['blocker'] ?? null, 'approach' => $v['approach'] ?? null, 'next_step' => $v['next_step'], 'next_type' => $v['next_type'], 'assignee_id' => (int) $v['assignee_id'], 'note' => $v['note'] ?? null, 'playbook_no' => $v['playbook_no'] ?? null, 'ai_run_id' => $v['ai_run_id'] ?? null,
            'review_at' => Carbon::createFromFormat('Y-m-d H:i', $v['review_on'].' '.($v['review_time'] ?? '00:00'))->startOfMinute()]);
        if ($theirs) {
            // ไม่บันทึกทับ แสดงของทั้งสองฝั่งให้เลือกเอง
            $request->session()->now('_old_input', $request->except('base', '_token'));

            return response()->view('deals.plan', ['ai' => null, 'd' => $d->refresh(), 'p' => null, 'base' => $theirs->no, 'theirs' => $theirs, 'people' => $this->calendar->people(), 'book' => $this->book->live()]);
        }

        if ($v['ai_run_id'] ?? null) {
            AiRun::whereKey($v['ai_run_id'])->update(['verdict' => 'used', 'verdict_by' => $request->user()->id]);
        }

        return Ui::done('บันทึกแผนฉบับที่ '.((int) $v['base'] + 1).' แล้ว', to: route('deals.show', $d));
    }

    public function plans(int $deal)
    {
        $d = $this->find($deal);

        return view('deals.plans', ['d' => $d, 'plans' => $d->plans()->with('author', 'assignee')->paginate(20)]);
    }

    /* ---------------- งวดชำระ ---------------- */

    public function addPayment(Request $request, int $deal)
    {
        $d = $this->editable($deal);
        $p = $d->payments()->create($this->payment($request));
        $this->deals->say('deal.payment', $d, 'ตั้ง'.$p->label.' '.Money::show($p->amount).' ของ '.$d->name);

        return Ui::done('เพิ่มงวดแล้ว');
    }

    public function savePayment(Request $request, int $deal, int $payment)
    {
        $d = $this->editable($deal);
        $p = $d->payments()->findOrFail($payment);
        $v = $this->payment($request);
        if ($v['amount'] < $p->paid) {
            throw ValidationException::withMessages(['amount' => 'รับเงินงวดนี้มาแล้ว '.Money::show($p->paid).' ตั้งต่ำกว่านี้ไม่ได้']);
        }
        $old = $p->amount;
        $p->update($v);
        $this->deals->say('deal.payment', $d, 'แก้'.$p->label.' ของ '.$d->name, $old !== $p->amount ? ['amount' => ['old' => Money::show($old), 'new' => Money::show($p->amount)]] : []);

        return Ui::done('บันทึกแล้ว');
    }

    public function dropPayment(int $deal, int $payment)
    {
        $d = $this->editable($deal);
        $p = $d->payments()->findOrFail($payment);
        if ($p->receipts()->exists()) {
            return Ui::fail('งวดนี้มีประวัติรับเงินแล้ว ลบไม่ได้');
        }
        $p->delete();
        $this->deals->say('deal.payment', $d, 'ลบ'.$p->label.' ของ '.$d->name);

        return Ui::done('ลบงวดแล้ว');
    }

    public function receive(Request $request, int $deal, int $payment)
    {
        $p = $this->editable($deal)->payments()->findOrFail($payment);
        $v = $request->validate(['request_id' => ['required', 'uuid'], 'amount' => ['required'], 'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'pay_by' => ['required', Rule::in(array_keys(DealReceipt::METHODS))], 'ref' => ['nullable', 'string', 'max:120']], [], ['amount' => 'จำนวนเงิน', 'paid_on' => 'วันที่รับเงิน', 'pay_by' => 'วิธีชำระ', 'ref' => 'เลขอ้างอิง']);
        $v['amount'] = Money::field($v['amount'], 'amount', 'จำนวนเงิน');
        $v['method'] = $v['pay_by']; // ช่องชื่อ method ในฟอร์มจะบัง form.method ของเบราว์เซอร์
        unset($v['pay_by']);

        return Ui::done($this->deals->receive($p, $v) ? 'รับเงิน '.Money::show($v['amount']).' แล้ว' : 'บันทึกรายการนี้ไว้แล้ว');
    }

    public function voidReceipt(Request $request, int $deal, int $receipt)
    {
        $d = $this->editable($deal);
        $r = DealReceipt::whereNull('voided_at')->whereIn('deal_payment_id', $d->payments()->pluck('id'))->findOrFail($receipt);
        $this->deals->voidReceipt($r, $request->validate(['note' => ['required', 'string', 'max:300']], [], ['note' => 'เหตุผล'])['note']);

        return Ui::done('ยกเลิกรายการรับเงินแล้ว');
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    private function find(int $id): Deal
    {
        $u = auth()->user();
        $d = Deal::here()->alive()->with('lead.owner')->findOrFail($id);
        abort_unless($u->can(Permissions::LEADS) || Activity::where('deal_id', $d->id)->where('assignee_id', $u->id)->where('status', '<>', 'cancelled')->exists(), 404);

        return $d;
    }

    private function editable(int $id): Deal
    {
        $d = $this->find($id);
        abort_unless($d->lead->editableBy(auth()->user()), 403, 'แก้ได้เฉพาะดีลของลีดที่ตัวเองดูแล');

        return $d;
    }

    private function ready(int $lead): Lead
    {
        $l = Lead::here()->findOrFail($lead);
        abort_unless($l->editableBy(auth()->user()), 403, 'เปิดได้เฉพาะลีดที่ตัวเองดูแล');
        if ($l->dnc_at || $l->status !== 'talking') {
            abort(redirect()->route('leads.show', $l)->with('error', $l->dnc_at ? 'รายนี้ห้ามติดต่อ เปิดดีลใหม่ไม่ได้' : 'เปิดดีลได้เมื่อลีดเป็นกำลังคุย บันทึกสายที่ได้คุยก่อน'));
        }

        return $l;
    }

    /** @return array{0: array, 1: array<int, int>} */
    private function read(Request $request, ?Deal $d = null): array
    {
        $has = $d ? $d->products()->pluck('products.id')->all() : [];
        $v = $request->validate(['name' => ['required', 'string', 'max:160'], 'value' => ['nullable'], 'products' => ['required', 'array', 'min:1', 'max:20'], 'products.*' => ['integer', Rule::exists('products', 'id')->where(fn ($q) => $q->where('workspace_id', $this->ctx->id())->where(fn ($x) => $x->whereNull('deleted_at')->orWhereIn('id', $has)))]],
            ['products.required' => 'เลือกสินค้าที่ลูกค้าสนใจอย่างน้อย 1 รายการ', 'products.*.exists' => 'ไม่พบสินค้านี้ในแคตตาล็อก'], ['name' => 'ชื่อดีล', 'value' => 'มูลค่า']);

        return [['name' => trim($v['name']), 'value' => Money::field($v['value'] ?? null, 'value', 'มูลค่า', false, 0)], array_map('intval', $v['products'])];
    }

    /** @return array<int, string> */
    private function products(array $has): array
    {
        return Product::here()->withTrashed()->with('vendor')->where(fn ($q) => $q->whereIn('id', $has)->orWhere(fn ($x) => $x->whereNull('deleted_at')->where('is_active', true)->whereRelation('vendor', 'is_active', true)))->orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->name.' ('.$p->vendor->name.')'])->all();
    }

    private function payment(Request $request): array
    {
        $v = $request->validate(['label' => ['required', 'string', 'max:120'], 'amount' => ['required'], 'due_on' => ['nullable', 'date_format:Y-m-d']], [], ['label' => 'ชื่องวด', 'amount' => 'จำนวนเงิน', 'due_on' => 'วันครบกำหนด']);

        return ['label' => $v['label'], 'amount' => Money::field($v['amount'], 'amount', 'จำนวนเงิน'), 'due_on' => $v['due_on'] ?? null];
    }
}
