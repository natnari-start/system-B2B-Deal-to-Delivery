<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Deal;
use App\Models\DncEvent;
use App\Models\Lead;
use App\Services\Audit;
use App\Services\DoNotContact;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** ห้ามติดต่อ ตั้งได้ทุกคนที่เห็นลีด เพราะคำขอของลูกค้าต้องมีผลทันที ยกเลิกได้เฉพาะคนดูแลทั้งทีม */
class DncController extends Controller
{
    public function __construct(private DoNotContact $dnc, private Audit $audit) {}

    public function index()
    {
        $q = Ui::q('q');
        $rows = DncEvent::here()->with('lead')->when($q !== '', fn ($x) => $x->where('label', 'like', Ui::like($q)))
            ->when(Ui::q('reason') !== '', fn ($x) => $x->where('reason', Ui::q('reason')))
            ->when(Ui::q('state') === 'lifted', fn ($x) => $x->whereNotNull('lifted_at'), fn ($x) => Ui::q('state') === 'all' ? $x : $x->whereNull('lifted_at'))
            ->latest('id')->paginate(Ui::perPage());

        return view('dnc.index', ['rows' => $rows, 'n' => DncEvent::here()->whereNull('lifted_at')->count(), 'month' => DncEvent::here()->where('created_at', '>=', now()->subDays(30))->count(), 'lifted' => DncEvent::here()->whereNotNull('lifted_at')->count()]);
    }

    public function panel(int $event)
    {
        return view('dnc.panel', ['e' => DncEvent::here()->with('lead')->findOrFail($event)]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['label' => ['required', 'string', 'max:160'], 'phone' => ['nullable', 'required_without:email', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:120']] + $this->rules(), ['phone.required_without' => 'ใส่เบอร์หรืออีเมลอย่างน้อย 1 อย่าง'] + $this->messages(), ['label' => 'ชื่อคนหรือบริษัท']);
        if (! $this->dnc->hashes([$d['phone'] ?? null], [$d['email'] ?? null])) {
            throw ValidationException::withMessages(['phone' => 'เบอร์โทรต้องมีอย่างน้อย 8 หลัก']);
        }
        $this->dnc->manual($d['label'], $d['phone'] ?? null, $d['email'] ?? null, $d['reason'], $d['note'] ?? null);

        return Ui::done('เพิ่มในรายชื่อห้ามติดต่อแล้ว');
    }

    public function lead(Request $request, int $lead)
    {
        $l = Lead::here()->findOrFail($lead);
        $d = $request->validate($this->rules(), $this->messages());
        if ($l->dnc_at) {
            return Ui::fail('ตั้งห้ามติดต่อไว้แล้ว');
        }
        $this->dnc->lead($l, $d['reason'], $d['note'] ?? null);

        return Ui::done('ตั้งห้ามติดต่อแล้ว เบอร์และอีเมลทั้งหมดของรายนี้ถูกปิด');
    }

    public function contact(Request $request, int $lead, int $contact)
    {
        $l = Lead::here()->findOrFail($lead);
        $c = $l->contacts()->findOrFail($contact);
        $d = $request->validate($this->rules(), $this->messages());
        if (! $c->reachable() && ! $c->is_blocked) {
            return Ui::fail('คนนี้ไม่มีเบอร์หรืออีเมลให้ปิด');
        }
        if ($c->is_blocked) {
            return Ui::fail('ตั้งห้ามติดต่อไว้แล้ว');
        }
        $this->dnc->contact($l, $c, $d['reason'], $d['note'] ?? null);

        return Ui::done('ปิดเบอร์และอีเมลของ '.$c->name.' แล้ว');
    }

    public function lift(Request $request, int $event)
    {
        $e = DncEvent::here()->whereNull('lifted_at')->findOrFail($event);
        $d = $request->validate(['lift_reason' => ['required', 'string', 'max:500'], 'lift_proof' => ['required', 'string', 'max:500']], [], ['lift_reason' => 'เหตุผล', 'lift_proof' => 'หลักฐาน']);
        $this->dnc->lift($e, $d['lift_reason'], $d['lift_proof']);

        return Ui::done('ยกเลิกห้ามติดต่อ '.$e->label.' แล้ว');
    }

    /** เปิดให้นัดเรื่องส่งมอบและชำระเงินของดีลที่ปิดการขายแล้ว */
    public function contract(Request $request, int $lead)
    {
        $l = Lead::here()->whereNotNull('dnc_at')->findOrFail($lead);
        $on = $request->boolean('on');
        if ($on && ! Deal::where('lead_id', $l->id)->where('status', 'open')->where('stage', '>=', 6)->exists()) {
            return Ui::fail('เปิดได้เมื่อมีดีลที่ปิดการขายแล้ว');
        }
        $note = $request->validate(['note' => [$on ? 'required' : 'nullable', 'string', 'max:300']], [], ['note' => 'เรื่องที่ต้องคุย'])['note'] ?? null;
        $this->dnc->contract($l, $on, $note);

        return Ui::done($on ? 'เปิดให้นัดเรื่องส่งมอบและชำระเงินได้แล้ว' : 'ปิดแล้ว');
    }

    /** บันทึกว่าแจ้งเจ้าของข้อมูลแล้ว */
    public function informed(Request $request, int $lead, int $contact)
    {
        $l = Lead::here()->findOrFail($lead);
        abort_unless($l->editableBy($request->user()), 403, 'แก้ได้เฉพาะลีดที่ตัวเองดูแล');
        $c = $l->contacts()->findOrFail($contact);
        $d = $request->validate(['informed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'informed_via' => ['required', Rule::in(array_keys(Contact::VIA))]], [], ['informed_on' => 'วันที่แจ้ง', 'informed_via' => 'ช่องทาง']);
        $c->update($d);
        $this->audit->log('lead.informed', 'แจ้งเจ้าของข้อมูล '.$c->name.' ของ '.$l->company, [], $l->workspace_id, 'lead:'.$l->id);

        return Ui::done('บันทึกว่าแจ้ง '.$c->name.' แล้ว');
    }

    private function rules(): array
    {
        return ['reason' => ['required', Rule::in(array_keys(DncEvent::REASONS))], 'note' => ['nullable', 'required_if:reason,other', 'string', 'max:500']];
    }

    private function messages(): array
    {
        return ['reason.required' => 'เลือกเหตุผล', 'note.required_if' => 'อธิบายเหตุผลสั้น ๆ'];
    }
}
