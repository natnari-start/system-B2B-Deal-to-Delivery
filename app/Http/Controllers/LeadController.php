<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Contact;
use App\Models\DncEvent;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use App\Services\Audit;
use App\Services\DoNotContact;
use App\Services\Forget;
use App\Services\LeadService;
use App\Services\Sheet;
use App\Services\WorkspaceContext;
use App\Support\LeadKeys;
use App\Support\Permissions;
use App\Support\Ui\Status;
use App\Support\Ui\Ui;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** ทะเบียนลีด ทุกคำสั่งหาแถวผ่าน lead() ของพื้นที่ที่เปิดอยู่ รหัสของพื้นที่อื่นได้ 404 */
class LeadController extends Controller
{
    public const SITE = '#^(https?://)?[^\s/]+\.[^\s]+$#iu';

    public function __construct(private LeadService $leads, private Audit $audit, private WorkspaceContext $ctx, private DoNotContact $dnc) {}

    public function index(Request $request)
    {
        $me = $request->user()->id;
        $n = Lead::here()->toBase()->selectRaw("count(*) total, sum(case when ready = 31 and dnc_at is null and status in ('new','talking') then 1 else 0 end) ok, sum(case when ready <> 31 and dnc_at is null and status in ('new','talking') then 1 else 0 end) todo, sum(case when dnc_at is not null then 1 else 0 end) dnc, sum(case when owner_id is null then 1 else 0 end) free")->first();
        $rows = $this->filtered()->with('industry', 'owner', 'products.vendor');
        $rows = Ui::sort($rows, ['company' => 'company', 'ready' => 'ready', 'new' => 'id', 'follow' => 'follow_on'], 'updated_at')->orderByDesc('id')->paginate(Ui::perPage());

        return view('leads.index', ['n' => $n, 'inform' => Contact::here()->uninformed()->distinct()->count('lead_id'), 'rows' => $rows, 'filters' => $this->fields(), 'me' => $me, 'owners' => $this->leads->owners(), 'holders' => $this->holders()]);
    }

    /** ยังไม่พร้อมโทร: ใกล้ครบที่สุดขึ้นก่อน */
    public function prep(Request $request)
    {
        $all = Ui::q('who') === 'all';
        $rows = Lead::here()->with('industry', 'owner')->where('ready', '<>', Lead::READY)->open()->when(! $all, fn ($q) => $q->where('owner_id', $request->user()->id))
            ->orderByRaw('(ready & 1) + ((ready & 2) / 2) + ((ready & 4) / 4) + ((ready & 8) / 8) + ((ready & 16) / 16) desc')->orderBy('id')->paginate(20)->withQueryString();

        return view('leads.prep', ['rows' => $rows, 'all' => $all]);
    }

    public function show(int $lead)
    {
        $l = $this->lead($lead)->load('industry', 'owner', 'contacts', 'tags', 'products.vendor', 'products.category', 'sources', 'facts.source', 'facts.author', 'deals.payments', 'inquiries.product', 'inquiries.contact', 'inquiries.lead');

        $log = $l->calls()->with('user')->limit(8)->get()->concat($l->emails()->with('author')->limit(8)->get())->sortByDesc(fn ($x) => $x instanceof Call ? $x->called_at : ($x->sent_at ?? $x->updated_at))->take(8)->values();

        return view('leads.show', ['l' => $l, 'tasks' => Activity::open()->where('lead_id', $l->id)->with('assignee', 'lead', 'deal')->orderBy('starts_at')->limit(6)->get(), 'touches' => $log, 'see' => Gate::allows(Permissions::MANAGE), 'dncs' => DncEvent::where('lead_id', $l->id)->latest('id')->get(), 'offPhone' => (bool) $this->dnc->hits([$l->phone]), 'can' => $l->editableBy(auth()->user()), 'owners' => $this->leads->owners(),
            'log' => AuditLog::where('subject', 'lead:'.$l->id)->latest('id')->limit(12)->get()]);
    }

    public function panel(int $lead)
    {
        $l = $this->lead($lead)->load('industry', 'owner', 'contacts', 'tags', 'products.vendor');

        return view('leads.panel', ['l' => $l, 'facts' => $l->facts()->live()->with('source')->limit(4)->get(), 'can' => $l->editableBy(auth()->user())]);
    }

    /** ลิงก์จากแจ้งเตือน ลีดอาจอยู่คนละพื้นที่กับที่เปิดอยู่ สลับให้ถ้าเข้าได้ */
    public function go(int $lead)
    {
        $l = Lead::whereIn('workspace_id', $this->ctx->allowed()->keys())->findOrFail($lead);
        $this->ctx->select($l->workspace_id);

        return redirect()->route('leads.show', $l);
    }

    public function create(Request $request)
    {
        return $this->form(new Lead(['owner_id' => auth()->id(), 'lead_kind' => $request->query('kind') === 'person' ? 'person' : 'company']));
    }

    public function edit(int $lead)
    {
        return $this->form($this->workable($lead)->load('tags', 'products', 'contacts', 'industry'));
    }

    public function store(Request $request)
    {
        $d = $this->read($request);
        $c = $request->validate([
            'c_name' => ['nullable', 'string', 'max:120', 'required_with:c_title,c_phone,c_email'], 'c_title' => ['nullable', 'string', 'max:120'], 'c_role' => ['nullable', Rule::in(array_keys(Contact::ROLES))], 'c_got' => ['nullable', Rule::in(array_keys(Contact::GOT))], 'c_origin' => ['nullable', 'string', 'max:200'],
            'c_phone' => ['nullable', 'string', 'max:30', 'regex:/\d{3}/'], 'c_email' => ['nullable', 'email', 'max:120'],
        ], ['c_phone.regex' => 'เบอร์ผู้ติดต่อไม่ถูกต้อง'], ['c_name' => 'ชื่อผู้ติดต่อ', 'c_email' => 'อีเมล', 'c_phone' => 'เบอร์ผู้ติดต่อ']);
        $this->refuse([$d['lead']['phone'], $c['c_phone'] ?? null], [$c['c_email'] ?? null], $d['lead']['website'], 'c_phone', 'c_email', $d['lead']['phone']);
        $this->refuseName($d['lead']['company']);
        if (! $request->boolean('force') && $back = $this->duplicates($d['lead'], $c['c_email'] ?? null, $c['c_phone'] ?? null)) {
            return $back;
        }
        $l = DB::transaction(function () use ($d, $c, $request) {
            $l = Lead::create($d['lead'] + ['workspace_id' => $this->ctx->id(), 'created_by' => $request->user()->id, 'owner_id' => $request->user()->id]);
            $l->tags()->sync($this->leads->tags($d['tags']));
            $l->products()->sync($d['products']);
            if ($c['c_name'] ?? null) {
                $l->contacts()->create(['workspace_id' => $l->workspace_id, 'name' => $c['c_name'], 'title' => $c['c_title'] ?? null, 'role' => $c['c_role'] ?? null, 'phone' => $c['c_phone'] ?? null, 'email' => $c['c_email'] ?? null, 'got_from' => $c['c_got'] ?? 'other', 'origin' => $c['c_origin'] ?? null, 'is_main' => true]);
            }
            $this->leads->refresh($l);
            $this->audit->log('lead.create', 'เพิ่มลีด '.$l->company, [], $l->workspace_id, 'lead:'.$l->id);

            return $l;
        });
        if ($l->owner_id !== $request->user()->id) {
            $this->leads->tell($l->owner_id, [$l]);
        }

        return Ui::done('เพิ่ม '.$l->company.' แล้ว', to: route('leads.show', $l));
    }

    public function update(Request $request, int $lead)
    {
        $l = $this->workable($lead);
        $d = $this->read($request, $l);
        $moved = LeadKeys::company($d['lead']['company']) !== $l->company_key || LeadKeys::domain($d['lead']['website']) !== $l->domain || LeadKeys::phone($d['lead']['phone']) !== $l->phone_key;
        if ($moved) {
            $this->refuse([LeadKeys::phone($d['lead']['phone']) !== $l->phone_key ? $d['lead']['phone'] : null], [], LeadKeys::domain($d['lead']['website']) !== $l->domain ? $d['lead']['website'] : null, 'phone', 'phone');
        }
        if ($moved && ! $request->boolean('force') && $back = $this->duplicates($d['lead'], null, null, $l->id)) {
            return $back;
        }
        DB::transaction(function () use ($l, $d) {
            $before = $l->getAttributes();
            $to = $d['lead']['owner_id'] ?? null;
            $has = array_key_exists('owner_id', $d['lead']);
            unset($d['lead']['owner_id']);
            $l->update($d['lead']);
            $diff = $this->audit->diff($l, $before);
            $x = $l->tags()->sync($this->leads->tags($d['tags']));
            $y = $l->products()->sync($d['products']);
            $this->leads->refresh($l);
            if ($diff || array_filter($x) || array_filter($y)) {
                $this->audit->log('lead.update', 'แก้ไขลีด '.$l->company, $diff, $l->workspace_id, 'lead:'.$l->id);
            }
            if ($has) {
                $this->leads->assign($l, $to);
            }
        });

        return Ui::done('บันทึกแล้ว', to: route('leads.show', $l));
    }

    public function status(Request $request, int $lead)
    {
        $l = $this->editable($lead);
        $to = $request->validate(['status' => ['required', Rule::in(array_keys(Status::opts('lead')))]])['status'];
        $old = $l->status;
        if ($old !== $to) {
            $l->update(['status' => $to]);
            $this->audit->log('lead.status', $l->company.' เป็น'.Status::opts('lead')[$to], ['status' => ['old' => $old, 'new' => $to]], $l->workspace_id, 'lead:'.$l->id);
        }

        return Ui::done('เปลี่ยนสถานะเป็น'.Status::opts('lead')[$to].'แล้ว');
    }

    public function assign(Request $request, int $lead)
    {
        $l = $this->lead($lead);
        $to = $request->validate(['owner_id' => ['nullable', Rule::in(array_keys($this->leads->owners()))]], [], ['owner_id' => 'ผู้ดูแล'])['owner_id'] ?? null;
        $this->leads->assign($l, $to ? (int) $to : null);

        return Ui::done($l->owner ? 'โอนให้ '.$l->owner->name.' แล้ว' : 'เอาผู้ดูแลออกแล้ว');
    }

    /** โอนลีดทั้งหมดของคนหนึ่งไปอีกคน ใช้ตอนลาออกหรือเปลี่ยนเขต */
    public function transfer(Request $request)
    {
        $d = $request->validate(['from' => ['required', Rule::in(array_keys($this->holders()))], 'to' => ['required', 'different:from', Rule::in(array_keys($this->leads->owners()))], 'scope' => ['required', 'in:open,all']],
            ['to.different' => 'เลือกคนรับที่ไม่ใช่คนเดิม'], ['from' => 'ลีดของ', 'to' => 'โอนให้', 'scope' => 'ลีดที่จะโอน']);
        $q = Lead::here()->when($d['from'] === 'none', fn ($x) => $x->whereNull('owner_id'), fn ($x) => $x->where('owner_id', $d['from']))->when($d['scope'] === 'open', fn ($x) => $x->where('status', '<>', 'closed'));
        $rows = $q->get();
        if ($rows->isEmpty()) {
            return Ui::fail('ไม่มีลีดที่ตรงกับที่เลือก');
        }
        DB::transaction(function () use ($rows, $d) {
            Activity::open()->whereIn('lead_id', $rows->modelKeys())->where(fn ($x) => $d['from'] === 'none' ? $x->whereNull('assignee_id') : $x->where('assignee_id', $d['from']))->update(['assignee_id' => $d['to']]);
            Lead::whereKey($rows->modelKeys())->update(['owner_id' => $d['to']]);
            $name = $this->leads->owners()[$d['to']];
            foreach ($rows as $l) {
                $this->audit->log('lead.assign', 'โอนลีด '.$l->company, ['owner_id' => ['old' => $this->holders()[$d['from']] ?? null, 'new' => $name]], $l->workspace_id, 'lead:'.$l->id);
            }
        });
        $this->leads->tell((int) $d['to'], $rows->all());

        return Ui::done('โอน '.$rows->count().' ลีดแล้ว', to: route('leads.index', ['owner' => $d['to']]));
    }

    public function merge(int $lead)
    {
        $l = $this->lead($lead)->load('contacts');
        $q = Ui::q('q');
        $rows = $q === '' ? $this->leads->similar($l->company, $l->website, $l->phone, $l->contacts->first()?->email, $l->contacts->first()?->phone, $l->id)
            : $this->search(Lead::here(), $q)->with('owner', 'contacts')->whereKeyNot($l->id)->orderBy('company')->limit(10)->get()->map(fn ($x) => ['lead' => $x, 'why' => '']);

        return view('leads.merge', ['l' => $l, 'rows' => $rows, 'q' => $q]);
    }

    public function doMerge(int $lead, int $into)
    {
        abort_if($lead === $into, 422);
        $from = $this->lead($lead);
        $to = $this->lead($into);
        $this->leads->merge($from, $to);

        return Ui::done('รวม '.$from->company.' เข้ากับ '.$to->company.' แล้ว', to: route('leads.show', $to));
    }

    public function destroy(int $lead)
    {
        $l = $this->lead($lead);
        $l->delete();
        $this->audit->log('lead.delete', 'ลบลีด '.$l->company, [], $l->workspace_id, 'lead:'.$l->id);

        return Ui::done('ลบ '.$l->company.' แล้ว', undo: route('leads.restore', $l->id), to: route('leads.index'));
    }

    public function restore(int $lead)
    {
        $l = Lead::here()->onlyTrashed()->findOrFail($lead);
        $l->restore();
        $this->leads->refresh($l);
        $this->audit->log('lead.restore', 'กู้คืนลีด '.$l->company, [], $l->workspace_id, 'lead:'.$l->id);

        return Ui::done('กู้คืน '.$l->company.' แล้ว');
    }

    public function export(Sheet $sheet)
    {
        $rows = $this->filtered()->with('industry', 'owner', 'tags', 'contacts')->orderBy('company')->limit(20000)->get();
        $this->audit->log('lead.export', 'ส่งออกลีด '.$rows->count().' ราย', [], $this->ctx->id());

        $stop = $this->dnc->all();

        return $sheet->download('dealone-leads.xlsx', ['บริษัท', 'อุตสาหกรรม', 'เว็บไซต์', 'เบอร์บริษัท', 'รายละเอียดธุรกิจ', 'ระบบปัจจุบัน', 'แหล่งที่มา', 'แท็ก', 'โน้ตฝ่ายขาย', 'ชื่อผู้ติดต่อ', 'ตำแหน่ง', 'เบอร์ผู้ติดต่อ', 'อีเมลผู้ติดต่อ', 'อีเมลผู้ดูแล', 'สถานะ', 'ความพร้อม', 'เพิ่มเมื่อ', 'ห้ามติดต่อ'],
            $rows->map(function (Lead $l) use ($stop) {
                // ไฟล์ถูกส่งต่อได้ รายที่ห้ามจึงไม่มีเบอร์และอีเมลออกไปเลย
                $c = $l->dnc_at ? null : $l->contacts->first(fn ($x) => ! $x->is_blocked);
                $tel = $l->dnc_at || array_intersect_key($this->dnc->hashes([$l->phone], []), $stop) ? null : $l->phone;

                return [$l->company, $l->industry?->name, $l->website, $tel, $l->about, $l->current_system, Lead::SOURCES[$l->source] ?? null, $l->tags->pluck('name')->implode(', '), $l->note, $c?->name, $c?->title, $c?->phone, $c?->email, $l->owner?->email, Status::opts('lead')[$l->status], $l->score().'/5', $l->created_at->format('Y-m-d'), $l->dnc_at ? 'ห้ามติดต่อ' : null];
            }));
    }

    /* ---------------- ผู้ติดต่อ ---------------- */

    public function addContact(Request $request, int $lead)
    {
        $l = $this->workable($lead);
        $d = $this->contact($request);
        $this->refuse([$d['phone']], [$d['email']], null, 'phone', 'email');
        DB::transaction(function () use ($l, $d) {
            $d['is_main'] = $d['is_main'] || ! $l->contacts()->exists();
            $c = $l->contacts()->create($d + ['workspace_id' => $l->workspace_id]);
            $this->only($l, $c);
            $this->audit->log('lead.contact', 'เพิ่มผู้ติดต่อ '.$c->name.' ของ '.$l->company, [], $l->workspace_id, 'lead:'.$l->id);
        });

        return Ui::done('เพิ่ม '.$d['name'].' แล้ว');
    }

    public function saveContact(Request $request, int $lead, int $contact)
    {
        $l = $this->workable($lead);
        $c = $l->contacts()->findOrFail($contact);
        $this->dnc->guard($l, $c);
        $d = $this->contact($request);
        $this->refuse([$d['phone']], [$d['email']], null, 'phone', 'email');
        DB::transaction(function () use ($l, $c, $d) {
            $before = $c->getAttributes();
            $d['is_main'] = $d['is_main'] || $c->is_main;
            $c->update($d);
            $this->only($l, $c);
            if ($diff = $this->audit->diff($c, $before)) {
                $this->audit->log('lead.contact', 'แก้ไขผู้ติดต่อ '.$c->name.' ของ '.$l->company, $diff, $l->workspace_id, 'lead:'.$l->id);
            }
        });

        return Ui::done('บันทึกแล้ว');
    }

    public function dropContact(int $lead, int $contact)
    {
        $l = $this->editable($lead);
        $c = $l->contacts()->findOrFail($contact);
        DB::transaction(function () use ($l, $c) {
            $c->delete();
            if ($c->is_main && $next = $l->contacts()->first()) {
                $next->update(['is_main' => true]);
            }
            $this->leads->refresh($l);
            $this->audit->log('lead.contact', 'ลบผู้ติดต่อ '.$c->name.' ของ '.$l->company, [], $l->workspace_id, 'lead:'.$l->id);
        });

        return Ui::done('ลบ '.$c->name.' แล้ว');
    }

    /** เจ้าตัวขอให้ลบ: ชื่อ เบอร์ อีเมลหายจากสาย อีเมล และดีลเก่าด้วย บันทึกไม่เก็บชื่อ */
    public function forgetContact(int $lead, int $contact, Forget $forget)
    {
        $l = Lead::here()->findOrFail($lead);
        $c = $l->contacts()->findOrFail($contact);
        $forget->contact($c);
        $this->audit->log('lead.forget', 'ลบข้อมูลส่วนตัวของผู้ติดต่อ 1 คนของ '.$l->company, [], $l->workspace_id, 'lead:'.$l->id);

        return Ui::done('ลบข้อมูลส่วนตัวแล้ว ประวัติงานยังอยู่');
    }

    /** คนหลักมีได้คนเดียวต่อบริษัท */
    private function only(Lead $l, Contact $c): void
    {
        if ($c->is_main) {
            Contact::where('lead_id', $l->id)->whereKeyNot($c->id)->update(['is_main' => false]);
        }
        $this->leads->refresh($l);
    }

    private function contact(Request $request): array
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'title' => ['nullable', 'string', 'max:120'], 'role' => ['nullable', Rule::in(array_keys(Contact::ROLES))], 'phone' => ['nullable', 'string', 'max:30', 'regex:/\d{3}/'],
            'email' => ['nullable', 'email', 'max:120'], 'origin' => ['nullable', 'string', 'max:200'], 'got_from' => ['nullable', Rule::in(array_keys(Contact::GOT))], 'got_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']], ['phone.regex' => 'เบอร์โทรไม่ถูกต้อง'], ['name' => 'ชื่อ', 'title' => 'ตำแหน่ง', 'role' => 'บทบาท', 'origin' => 'ได้ข้อมูลจาก', 'got_on' => 'วันที่ได้ข้อมูล']);
        $d['got_from'] ??= 'other';
        $d['got_on'] ??= today()->toDateString();

        return $d + ['title' => null, 'role' => null, 'phone' => null, 'email' => null, 'origin' => null, 'is_main' => $request->boolean('is_main')];
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    private function lead(int $id): Lead
    {
        return Lead::here()->findOrFail($id);
    }

    private function editable(int $id): Lead
    {
        $l = $this->lead($id);
        abort_unless($l->editableBy(auth()->user()), 403, 'แก้ได้เฉพาะลีดที่ตัวเองดูแล');

        return $l;
    }

    /** แก้ข้อมูลของรายที่ห้ามติดต่อไม่ได้ จนกว่าผู้จัดการยกเลิก */
    private function workable(int $id): Lead
    {
        $l = $this->editable($id);
        $this->dnc->guard($l);

        return $l;
    }

    /** ข้อมูลที่กรอกตรงกับรายชื่อห้ามติดต่อ: ไม่บันทึก และบอกว่าช่องไหน */
    private function refuse(array $phones, array $emails, ?string $website, string $phoneField, string $emailField, ?string $own = null): void
    {
        $e = [];
        foreach (array_filter($phones) as $p) {
            if ($this->dnc->hits([$p])) {
                $e[$own !== null && $p === $own ? 'phone' : $phoneField] = 'เบอร์นี้อยู่ในรายชื่อห้ามติดต่อ';
            }
        }
        if (array_filter($emails) && $this->dnc->hits([], $emails)) {
            $e[$emailField] = 'อีเมลนี้อยู่ในรายชื่อห้ามติดต่อ';
        }
        if ($website && $this->dnc->hits([], [], $website)) {
            $e['website'] = 'เว็บไซต์นี้เป็นของรายที่ห้ามติดต่อ';
        }
        if ($e) {
            throw ValidationException::withMessages($e);
        }
    }

    /** ชื่อตรงกันอาจเป็นคนละบริษัท ผู้จัดการยืนยันเพิ่มได้ เซลส์เพิ่มเองไม่ได้ */
    private function refuseName(string $company): void
    {
        if (! Gate::allows(Permissions::MANAGE) && $this->dnc->nameHit($company)) {
            throw ValidationException::withMessages(['company' => 'บริษัทนี้อยู่ในรายชื่อห้ามติดต่อ ถ้าเป็นคนละบริษัท ให้ผู้จัดการทีมเพิ่มให้']);
        }
    }

    private function form(Lead $l)
    {
        $has = $l->exists ? $l->products->modelKeys() : [];
        $products = Product::here()->withTrashed()->with('vendor')->where(fn ($q) => $q->whereIn('id', $has)->orWhere(fn ($x) => $x->whereNull('deleted_at')->where('is_active', true)->whereRelation('vendor', 'is_active', true)))->orderBy('name')->get();

        return view('leads.form', ['l' => $l, 'industries' => Industry::here()->orderBy('name')->pluck('name'), 'tags' => Tag::here()->orderBy('name')->pluck('name'), 'has' => $has,
            'products' => $products->mapWithKeys(fn ($p) => [$p->id => $p->name.' ('.$p->vendor->name.')'])->all(), 'owners' => $this->leads->owners(), 'manage' => Gate::allows(Permissions::MANAGE)]);
    }

    /** @return array{lead: array, tags: ?string, products: array<int, int>} */
    private function read(Request $request, ?Lead $l = null): array
    {
        $has = $l ? $l->products()->pluck('products.id')->all() : [];
        $manage = Gate::allows(Permissions::MANAGE);
        $personal = $l ? $l->isPerson() : $request->input('lead_kind') === 'person';
        $d = $request->validate([
            'lead_kind' => ['sometimes', Rule::in(array_keys(Lead::KINDS))],
            'facebook_post_url' => ['nullable', 'url:http,https', 'max:500'],
            'facebook_profile_url' => ['nullable', 'url:http,https', 'max:500'],
            'line_contact' => ['nullable', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:160'], 'industry' => ['nullable', 'string', 'max:80'], 'website' => ['nullable', 'string', 'max:190', 'regex:'.self::SITE], 'phone' => ['nullable', 'string', 'max:30', 'regex:/\d{3}/'],
            'about' => ['nullable', 'string', 'max:3000'], 'current_system' => ['nullable', 'string', 'max:500'], 'source' => ['nullable', Rule::in(array_keys(Lead::SOURCES))], 'source_note' => ['nullable', 'string', 'max:200'],
            'status' => ['required', Rule::in(array_keys(Status::opts('lead')))], 'note' => ['nullable', 'string', 'max:5000'], 'opener' => ['nullable', 'string', 'max:500'], 'questions' => ['nullable', 'string', 'max:3000'], 'tags' => ['nullable', 'string', 'max:500'],
            'products' => ['nullable', 'array', 'max:20'], 'products.*' => ['integer', Rule::exists('products', 'id')->where(fn ($q) => $q->where('workspace_id', $this->ctx->id())->where(fn ($x) => $x->whereNull('deleted_at')->orWhereIn('id', $has)))],
            'province' => ['nullable', 'string', 'max:80'],
            'commission_company' => ['nullable', 'required_with:commission_type,commission_value', Rule::in(array_keys(Lead::COMMISSION_COMPANIES))],
            'commission_type' => ['nullable', 'required_with:commission_value', Rule::in(array_keys(Lead::COMMISSION_TYPES))],
            'commission_value' => ['nullable', 'required_with:commission_type', 'numeric', 'decimal:0,2', 'min:0', $request->input('commission_type') === 'percent' ? 'max:100' : 'max:9999999999.99'],
            'owner_id' => ['nullable', Rule::in(array_merge(array_keys($this->leads->owners()), array_filter([$l?->owner_id])))],
        ], ['website.regex' => 'เว็บไซต์ไม่ถูกรูปแบบ เช่น example.com', 'phone.regex' => 'เบอร์โทรไม่ถูกต้อง', 'products.*.exists' => 'ไม่พบสินค้านี้ในแคตตาล็อก'],
            ['company' => $personal ? 'ชื่อบุคคล' : 'ชื่อบริษัท', 'facebook_post_url' => 'ลิงก์โพสต์ Facebook', 'facebook_profile_url' => 'ลิงก์โปรไฟล์ Facebook', 'line_contact' => 'LINE', 'province' => 'จังหวัดที่อยู่', 'industry' => 'อุตสาหกรรม', 'website' => 'เว็บไซต์', 'about' => 'รายละเอียดธุรกิจ', 'current_system' => 'ระบบที่ใช้อยู่', 'source' => 'แหล่งที่มา', 'note' => 'โน้ตฝ่ายขาย', 'opener' => 'ประโยคเปิดสาย', 'questions' => 'คำถาม', 'tags' => 'แท็ก', 'commission_company' => 'บริษัทผู้จ่ายคอมมิชชั่น', 'commission_type' => 'รูปแบบคอมมิชชั่น', 'commission_value' => 'คอมมิชชั่น', 'owner_id' => 'ผู้ดูแล', 'status' => 'สถานะ']);
        $lead = ['industry_id' => $this->leads->industry($d['industry'] ?? null)];
        foreach (['company', 'website', 'phone', 'about', 'current_system', 'source', 'source_note', 'status', 'note', 'opener', 'questions'] as $k) {
            $lead[$k] = $d[$k] ?? null;
        }
        if ($personal) {
            $lead += array_intersect_key($d, array_flip(['facebook_post_url', 'facebook_profile_url', 'line_contact']));
            if (! $l) {
                $lead['lead_kind'] = 'person';
            }
        }
        if ($request->has('province')) {
            $lead['province'] = $d['province'] ?? null;
        }
        if ($request->hasAny(['commission_company', 'commission_type', 'commission_value'])) {
            $lead['commission_company'] = $d['commission_company'] ?? null;
            $lead['commission_type'] = $d['commission_type'] ?? null;
            $lead['commission_value'] = $d['commission_value'] ?? null;
        }
        if ($manage && $request->has('owner_id')) {
            $lead['owner_id'] = ($d['owner_id'] ?? null) ? (int) $d['owner_id'] : null;
        }

        return ['lead' => $lead, 'tags' => $d['tags'] ?? null, 'products' => array_map('intval', $d['products'] ?? [])];
    }

    /** พบรายที่น่าจะซ้ำ: กลับไปที่ฟอร์มพร้อมรายชื่อ ผู้ใช้ตัดสินใจเองว่าจะเปิดรายเดิมหรือเพิ่มใหม่ */
    private function duplicates(array $d, ?string $email, ?string $phone, ?int $except = null)
    {
        $hit = $this->leads->similar($d['company'], $d['website'], $d['phone'], $email, $phone, $except);

        return $hit->isEmpty() ? null : back()->withInput()->with('dups', $hit->map(fn ($h) => ['id' => $h['lead']->id, 'company' => $h['lead']->company, 'owner' => $h['lead']->owner?->name, 'why' => $h['why']])->all());
    }

    /** คนที่มีลีดอยู่ในมือตอนนี้ รวมคนที่ออกจากทีมหรือปิดบัญชีแล้ว @return array<int|string, string> */
    private function holders(): array
    {
        $ids = Lead::here()->whereNotNull('owner_id')->distinct()->pluck('owner_id');
        $out = User::whereKey($ids)->orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => $u->name.($u->is_active ? '' : ' (ปิดบัญชีแล้ว)')])->all();

        return $out + (Lead::here()->whereNull('owner_id')->exists() ? ['none' => 'ลีดที่ไม่มีผู้ดูแล'] : []);
    }

    private function fields(): array
    {
        $rows = [
            ['name' => 'kind', 'label' => 'ประเภทลีด', 'opts' => Lead::KINDS],
            ['name' => 'industry', 'label' => 'อุตสาหกรรม', 'opts' => Industry::here()->orderBy('name')->pluck('name', 'id')->all()],
            ['name' => 'owner', 'label' => 'ผู้ดูแล', 'opts' => $this->holders()],
            ['name' => 'status', 'label' => 'สถานะ', 'opts' => Status::opts('lead')],
            ['name' => 'source', 'label' => 'แหล่งที่มา', 'opts' => Lead::SOURCES],
            ['name' => 'tag', 'label' => 'แท็ก', 'opts' => Tag::here()->orderBy('name')->pluck('name', 'id')->all()],
        ];

        return array_values(array_filter($rows, fn ($f) => $f['opts'] !== []));
    }

    private function filtered(): Builder
    {
        $q = Lead::here();
        $id = fn (string $k) => ctype_digit(Ui::q($k)) ? (int) Ui::q($k) : null;
        $q->when(isset(Lead::KINDS[Ui::q('kind')]), fn ($x) => $x->where('lead_kind', Ui::q('kind')))
            ->when($id('industry'), fn ($x, $v) => $x->where('industry_id', $v))
            ->when($id('owner'), fn ($x, $v) => $x->where('owner_id', $v))->when(Ui::q('owner') === 'none', fn ($x) => $x->whereNull('owner_id'))
            ->when($id('tag'), fn ($x, $v) => $x->whereHas('tags', fn ($t) => $t->whereKey($v)))
            ->when(isset(Status::opts('lead')[Ui::q('status')]), fn ($x) => $x->where('status', Ui::q('status')))
            ->when(isset(Lead::SOURCES[Ui::q('source')]), fn ($x) => $x->where('source', Ui::q('source')));
        match (Ui::q('k')) {
            'ready' => $q->where('ready', Lead::READY)->open(),
            'todo' => $q->where('ready', '<>', Lead::READY)->open(),
            'dnc' => $q->whereNotNull('dnc_at'),
            'follow' => $q->open()->whereDate('follow_on', '<=', today()),
            'inform' => $q->whereHas('contacts', fn ($c) => $c->uninformed()),
            'forget' => $q->whereIn('leads.id', Forget::due(Forget::WARN)->where('contacts.workspace_id', $this->ctx->id())->select('contacts.lead_id')),
            'talking' => $q->where('status', 'talking'),
            'free' => $q->whereNull('owner_id'),
            default => null,
        };

        return Ui::q('q') === '' ? $q : $this->search($q, Ui::q('q'));
    }

    private function search(Builder $q, string $s): Builder
    {
        $like = Ui::like($s);
        $num = preg_replace('/\D/', '', $s);
        $num = strlen($num) >= 4 && preg_match('/^[\d\s\-+()]+$/', $s) ? '%'.$num.'%' : null;

        return $q->where(fn ($x) => $x->where('company', 'like', $like)->orWhere('website', 'like', $like)->when($num, fn ($y) => $y->orWhere('phone_key', 'like', $num))
            ->orWhereHas('contacts', fn ($y) => $y->where(fn ($z) => $z->where('name', 'like', $like)->orWhere('email', 'like', $like)->when($num, fn ($k) => $k->orWhere('phone_key', 'like', $num))))
            ->orWhereHas('products', fn ($y) => $y->where('products.name', 'like', $like)));
    }
}
