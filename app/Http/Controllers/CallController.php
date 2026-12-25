<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Call;
use App\Models\Lead;
use App\Models\Product;
use App\Services\Audit;
use App\Services\CalendarService;
use App\Services\ContactLog;
use App\Services\DoNotContact;
use App\Services\LeadService;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CallController extends Controller
{
    public function __construct(private ContactLog $log, private DoNotContact $dnc, private Audit $audit, private LeadService $leads, private WorkspaceContext $ctx) {}

    public function index(Request $request)
    {
        $base = fn () => Call::here()->valid();
        $n = ['today' => $base()->whereDate('called_at', today())->count(), 'week' => $base()->where('called_at', '>=', now()->startOfWeek())->count(),
            'talked' => $base()->where('called_at', '>=', now()->startOfWeek())->whereIn('result', ['talked', 'callback', 'refused', 'stop'])->count(), 'due' => Lead::here()->open()->whereDate('follow_on', '<=', today())->count()];
        $rows = $this->filter(Call::here())->with('lead', 'user', 'products')->orderByDesc('called_at')->orderByDesc('id')->paginate(Ui::perPage());

        return view('calls.index', ['rows' => $rows, 'n' => $n, 'me' => $request->user()->id, 'people' => $this->people()]);
    }

    public function panel(int $call)
    {
        $c = $this->call($call);

        return view('calls.panel', ['c' => $c, 'can' => $c->lead->editableBy(auth()->user())]);
    }

    /** เลือกว่าจะบันทึกสายของรายไหน */
    public function pick(Request $request)
    {
        $q = Ui::q('q');
        $me = $request->user();
        $rows = Lead::here()->whereNull('dnc_at')->with('industry', 'contacts', 'owner')->when(! $me->can(Permissions::MANAGE), fn ($x) => $x->where('owner_id', $me->id))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('company', 'like', Ui::like($q))->orWhereHas('contacts', fn ($c) => $c->where('name', 'like', Ui::like($q)))), fn ($x) => $x->whereIn('status', ['new', 'talking']))
            ->orderByRaw('case when follow_on is null then 1 else 0 end')->orderBy('follow_on')->orderByDesc('ready')->orderBy('id')->limit(12)->get();

        return view('calls.pick', ['rows' => $rows, 'q' => $q]);
    }

    public function create(int $lead)
    {
        $l = $this->lead($lead)->load('contacts', 'products.vendor');

        return view('calls.form', ['l' => $l, 'c' => new Call(['called_at' => now(), 'request_id' => (string) Str::uuid(), 'result' => null]), 'due' => Activity::open()->where('lead_id', $l->id)->whereIn('type', ['call', 'meet', 'demo', 'mail'])->orderBy('starts_at')->get(), 'has' => $l->products->mapWithKeys(fn ($p) => [$p->id => ''])->all(), 'catalog' => $this->catalog()]);
    }

    public function store(Request $request, int $lead)
    {
        $l = $this->lead($lead);
        $d = $this->read($request, $l);
        $c = $d['contact'];
        $this->dnc->guard($l, $c);
        [$call, $new] = $this->log->call($l, $c, $d);
        if (! $new) {
            return Ui::done('บันทึกสายนี้ไว้แล้ว', to: route('leads.show', $l));
        }
        if ($request->input('then') === 'email' && $call->result !== 'stop') {
            return redirect()->route('leads.show', $l)->with('draft', $call->id);
        }

        return Ui::done($call->result === 'stop' ? 'บันทึกแล้ว และตั้งห้ามติดต่อให้ทันที' : 'บันทึกการโทรแล้ว', to: route('leads.show', $l));
    }

    public function edit(int $call)
    {
        $c = $this->editable($call);
        $l = $this->lead($c->lead_id)->load('contacts', 'products.vendor');
        $on = $c->products->mapWithKeys(fn ($p) => [$p->id => $p->pivot->interest])->all();

        return view('calls.form', ['l' => $l, 'c' => $c, 'due' => collect(), 'has' => $on + $l->products->mapWithKeys(fn ($p) => [$p->id => ''])->all(), 'catalog' => $this->catalog()]);
    }

    /** แก้รายละเอียดได้ แต่ผลการโทรและความต้องการที่ยืนยันแล้วเปลี่ยนไม่ได้ บันทึกผิดให้ยกเลิกสายแล้วบันทึกใหม่ */
    public function update(Request $request, int $call)
    {
        $c = $this->editable($call);
        $d = $this->read($request, $c->lead, $c);
        DB::transaction(function () use ($c, $d) {
            $before = $c->getAttributes();
            $c->update(array_diff_key($d['call'], ['request_id' => 1, 'result' => 1]));
            $this->log->products($c, $c->lead, $d['products']);
            if ($c->wasChanged(['follow_on', 'follow_kind', 'next_step']) && $this->log->isLatest($c)) {
                $c->follow_on ? $this->log->follow($c->lead, $c) : app(CalendarService::class)->cancelWhere(fn ($q) => $q->where('lead_id', $c->lead_id)->where('origin', 'follow'), 'เอาวันติดตามออกจากสายแล้ว');
            }
            $this->log->sync($c->lead);
            if ($diff = $this->audit->diff($c, $before)) {
                $this->audit->log('call.update', 'แก้บันทึกสายของ '.$c->lead->company, $diff, $c->workspace_id, 'lead:'.$c->lead_id);
            }
        });

        return Ui::done('บันทึกแล้ว', to: route('leads.show', $c->lead_id));
    }

    public function void(Request $request, int $call)
    {
        $c = $this->editable($call);
        $this->log->voidCall($c, $request->validate(['note' => ['required', 'string', 'max:300']], [], ['note' => 'เหตุผล'])['note']);

        return Ui::done('ยกเลิกบันทึกสายแล้ว ยังเปิดดูย้อนหลังได้');
    }

    /** ผลการนำเสนอ: สินค้าที่คุยแต่ละครั้งและความสนใจ */
    public function pitch()
    {
        $q = Ui::q('q');
        $rows = $this->pitches()->join('leads', 'leads.id', '=', 'calls.lead_id')->join('vendors', 'vendors.id', '=', 'products.vendor_id')->leftJoin('users', 'users.id', '=', 'calls.user_id')
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('leads.company', 'like', Ui::like($q))->orWhere('calls.contact_name', 'like', Ui::like($q))->orWhere('products.name', 'like', Ui::like($q))->orWhere('vendors.name', 'like', Ui::like($q))))
            ->when(ctype_digit(Ui::q('vendor')), fn ($x) => $x->where('products.vendor_id', (int) Ui::q('vendor')))
            ->when(ctype_digit(Ui::q('by')), fn ($x) => $x->where('calls.user_id', (int) Ui::q('by')))
            ->when(isset(Call::INTEREST[Ui::q('k')]), fn ($x) => $x->where('call_product.interest', Ui::q('k')))
            ->select('call_product.id', 'call_product.interest', 'calls.id as call_id', 'calls.called_at', 'calls.contact_name', 'leads.company', 'products.name as product', 'vendors.name as vendor', 'users.name as by')
            ->orderByDesc('calls.called_at')->orderByDesc('call_product.id')->paginate(Ui::perPage());
        $n = $this->pitches()->selectRaw('call_product.interest i, count(*) n')->groupBy('call_product.interest')->pluck('n', 'i');

        return view('calls.pitch', ['rows' => $rows, 'n' => $n, 'people' => $this->people(), 'vendors' => DB::table('vendors')->where('workspace_id', $this->ctx->id())->orderBy('name')->pluck('name', 'id')->all()]);
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    private function pitches()
    {
        return DB::table('call_product')->join('calls', 'calls.id', '=', 'call_product.call_id')->join('products', 'products.id', '=', 'call_product.product_id')->where('calls.workspace_id', $this->ctx->id())->whereNull('calls.voided_at');
    }

    private function filter($q)
    {
        $s = Ui::q('q');

        return $q->when($s !== '', fn ($x) => $x->where(fn ($y) => $y->where('contact_name', 'like', Ui::like($s))->orWhere('note', 'like', Ui::like($s))->orWhereHas('lead', fn ($l) => $l->where('company', 'like', Ui::like($s)))))
            ->when(isset(Call::RESULTS[Ui::q('result')]), fn ($x) => $x->where('result', Ui::q('result')))
            ->when(ctype_digit(Ui::q('by')), fn ($x) => $x->where('user_id', (int) Ui::q('by')))
            ->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', Ui::q('from')), fn ($x) => $x->whereDate('called_at', '>=', Ui::q('from')))
            ->when(Ui::q('void') === '1', fn ($x) => $x->whereNotNull('voided_at'), fn ($x) => $x->whereNull('voided_at'));
    }

    /** @return array<int, string> คนที่เคยบันทึกสายในพื้นที่นี้ */
    private function people(): array
    {
        return DB::table('users')->whereIn('id', Call::here()->select('user_id'))->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    private function catalog(): array
    {
        return Product::here()->where('is_active', true)->whereRelation('vendor', 'is_active', true)->with('vendor')->orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->name.' ('.$p->vendor->name.')'])->all();
    }

    private function lead(int $id): Lead
    {
        $l = Lead::here()->findOrFail($id);
        abort_unless($l->editableBy(auth()->user()), 403, 'บันทึกได้เฉพาะลีดที่ตัวเองดูแล');
        $this->dnc->guard($l);

        return $l;
    }

    private function call(int $id): Call
    {
        return Call::here()->with('lead', 'user', 'products.vendor', 'facts', 'emails')->findOrFail($id);
    }

    private function editable(int $id): Call
    {
        $c = $this->call($id);
        abort_unless($c->lead->editableBy(auth()->user()), 403, 'แก้ได้เฉพาะลีดที่ตัวเองดูแล');
        abort_if($c->voided_at !== null || $c->lead->trashed(), 409, 'สายนี้ยกเลิกแล้ว');

        return $c;
    }

    private function read(Request $request, Lead $l, ?Call $old = null): array
    {
        $ws = $this->ctx->id();
        $was = $old ? $old->products->modelKeys() : [];
        $d = $request->validate([
            'request_id' => [$old ? 'nullable' : 'required', 'uuid'], 'result' => [$old ? 'nullable' : 'required', Rule::in(array_keys(Call::RESULTS))], 'contact_id' => ['nullable', Rule::exists('contacts', 'id')->where('lead_id', $l->id)],
            'called_on' => ['required', 'date_format:Y-m-d'], 'called_time' => ['required', 'date_format:H:i'], 'note' => ['nullable', 'string', 'max:5000'], 'needs' => ['nullable', 'string', 'max:3000'], 'promise' => ['nullable', 'string', 'max:2000'],
            'products' => ['nullable', 'array', 'max:30'], 'products.*' => ['nullable', Rule::in(array_keys(Call::INTEREST))], 'mail_ok' => ['nullable', 'in:yes,no'], 'done' => ['nullable', 'array', 'max:30'], 'done.*' => ['integer'],
        ] + self::followRules($old?->follow_on), ['result.required' => 'เลือกผลการโทร', 'called_time.date_format' => 'ใส่เวลาแบบ 14:30'] + self::followMessages(), ['called_on' => 'วันที่โทร', 'called_time' => 'เวลา', 'note' => 'สิ่งที่คุย', 'needs' => 'ความต้องการ', 'promise' => 'สิ่งที่รับปาก', 'next_step' => 'ขั้นตอนถัดไป', 'contact_id' => 'ผู้ติดต่อ']);
        $at = Carbon::createFromFormat('Y-m-d H:i', $d['called_on'].' '.$d['called_time'])->startOfMinute();
        if ($at->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages(['called_time' => 'เวลาโทรเป็นอนาคต']);
        }
        $result = $old?->result ?? $d['result'];
        $products = $result === 'noanswer' ? [] : array_filter($d['products'] ?? []);
        $known = Product::here()->withTrashed()->whereKey(array_keys($products))->get();
        if ($known->filter(fn ($p) => ! $p->trashed() || in_array($p->id, $was, true))->count() !== count($products)) {
            throw ValidationException::withMessages(['products' => 'ไม่พบสินค้าบางรายการในแคตตาล็อก รีเฟรชหน้าแล้วเลือกใหม่']);
        }
        $talk = $result !== 'noanswer';
        $needs = array_values(array_unique(array_filter(array_map(fn ($t) => mb_substr(ltrim(trim($t), "-•* \t"), 0, 500), preg_split('/\R/u', (string) ($d['needs'] ?? ''))))));
        $c = ($d['contact_id'] ?? null) ? $l->contacts()->find($d['contact_id']) : null;
        $call = ['request_id' => $d['request_id'] ?? null, 'result' => $result, 'called_at' => $at, 'note' => $d['note'] ?? null, 'promise' => $talk ? $d['promise'] ?? null : null] + ($result === 'stop' ? ['next_step' => null, 'follow_on' => null, 'follow_kind' => null] : self::follow($d));
        if ($old) {
            $call += ['contact_id' => $c?->id, 'contact_name' => $c?->name];
        }

        return ['contact' => $c, 'call' => $call, 'products' => $products, 'needs' => array_slice($needs, 0, 20), 'mail_ok' => $d['mail_ok'] ?? null, 'informed' => $request->boolean('informed'), 'done' => $d['done'] ?? []];
    }

    /** วันเดิมที่ผ่านมาแล้วเก็บไว้ได้ แต่ตั้งวันใหม่ย้อนหลังไม่ได้ */
    public static function followRules(?Carbon $keep = null): array
    {
        $same = $keep && request()->input('follow_on') === $keep->toDateString();

        return ['next_step' => ['nullable', 'string', 'max:300'], 'follow_on' => array_merge(['nullable', 'date_format:Y-m-d'], $same ? [] : ['after_or_equal:today']), 'follow_kind' => ['nullable', 'required_with:follow_on', 'in:team,agreed']];
    }

    public static function followMessages(): array
    {
        return ['follow_on.after_or_equal' => 'วันติดตามต้องเป็นวันนี้หรือหลังจากนี้', 'follow_kind.required_with' => 'เลือกว่าวันนี้ใครเป็นคนกำหนด'];
    }

    public static function follow(array $d): array
    {
        $on = $d['follow_on'] ?? null;

        return ['next_step' => $d['next_step'] ?? null, 'follow_on' => $on, 'follow_kind' => $on ? $d['follow_kind'] : null];
    }
}
