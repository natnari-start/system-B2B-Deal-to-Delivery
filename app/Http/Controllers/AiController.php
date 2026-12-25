<?php

namespace App\Http\Controllers;

use App\Models\AiRun;
use App\Models\Deal;
use App\Models\Email;
use App\Models\Lead;
use App\Services\Ai\AiFailed;
use App\Services\Ai\Assistant;
use App\Services\Ai\OpenRouter;
use App\Services\Audit;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** ปุ่ม AI ทุกหน้าเรียกที่นี่ ผลเป็นข้อเสนอ คนกดใช้เอง */
class AiController extends Controller
{
    public function __construct(private Assistant $ai) {}

    /** ดีลที่กำลังทำ พร้อมผลวิเคราะห์ล่าสุด */
    public function index(Request $request)
    {
        $q = Ui::q('q');
        $mine = Ui::q('who') !== 'all';
        $rows = Deal::here()->alive()->where('status', 'open')->where('stage', '<', 7)->with('lead.owner')->when($mine, fn ($x) => $x->whereRelation('lead', 'owner_id', $request->user()->id))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', Ui::like($q))->orWhereHas('lead', fn ($l) => $l->where('company', 'like', Ui::like($q)))))->orderByDesc('stage')->orderByDesc('id')->paginate(Ui::perPage());
        $runs = AiRun::whereIn('id', AiRun::whereIn('deal_id', $rows->modelKeys())->where('job', 'deal')->where('status', 'done')->selectRaw('max(id)')->groupBy('deal_id'))->get()->keyBy('deal_id');

        return view('ai.index', ['rows' => $rows, 'runs' => $runs, 'on' => OpenRouter::on(), 'mine' => $mine]);
    }

    public function preview(Request $request)
    {
        return $this->try(fn () => response()->json(['ok' => true, 'text' => Assistant::readable($this->ai->prepare(...$this->read($request))['messages'])]));
    }

    public function start(Request $request)
    {
        return $this->try(fn () => $this->answer($this->ai->start(...$this->read($request) + ['again' => $request->boolean('again')])));
    }

    /** เรียก AI จริง ใช้เวลาได้ถึงนาทีครึ่ง ปิดหน้าไปแล้วยังทำต่อจนจบ */
    public function work(int $run)
    {
        $r = $this->find($run);
        if (in_array($r->status, ['queued', 'running'], true)) {
            ignore_user_abort(true);
            function_exists('set_time_limit') && @set_time_limit(150);
            $r = $this->ai->work($r);
        }

        return $this->answer($r);
    }

    public function show(int $run)
    {
        return $this->answer($this->find($run));
    }

    /** ข้อความที่ส่งออกไปจริง */
    public function sent(int $run)
    {
        $r = $this->find($run);
        $s = json_decode((string) $r->sent, true);

        return response()->json(['ok' => (bool) $s, 'text' => $s ? Assistant::readable($s['messages']) : 'ข้อความถูกลบแล้วหลังครบ 90 วัน']);
    }

    public function verdict(Request $request, int $run, Audit $audit)
    {
        $r = $this->find($run);
        $v = $request->validate(['verdict' => ['required', 'in:used,bad']])['verdict'];
        abort_unless($r->status === 'done', 409);
        $r->update(['verdict' => $v, 'verdict_by' => $request->user()->id]);
        if ($v === 'used') {
            $audit->log('ai.used', 'ใช้ผลจาก AI: '.AiRun::JOBS[$r->job][0].' ของ '.$r->lead->company, [], $r->workspace_id, 'lead:'.$r->lead_id);
        }

        return Ui::done($v === 'bad' ? 'บันทึกว่าไม่ตรงแล้ว ครั้งหน้าระบบจะวิเคราะห์ใหม่' : 'บันทึกแล้ว');
    }

    /** ใส่บทก่อนโทรจากบรีฟ แก้ในช่องก่อนบันทึกได้ */
    public function brief(Request $request, int $lead, Audit $audit)
    {
        $l = Lead::here()->findOrFail($lead);
        abort_unless($l->editableBy($request->user()), 403);
        $d = $request->validate(['opener' => ['required', 'string', 'max:500'], 'questions' => ['nullable', 'string', 'max:2000'], 'run' => ['nullable', 'integer']], [], ['opener' => 'ประโยคเปิดสาย', 'questions' => 'คำถาม']);
        $before = $l->getAttributes();
        $l->update(['opener' => $d['opener'], 'questions' => $d['questions'] ?? null]);
        app(\App\Services\LeadService::class)->refresh($l);
        $audit->log('lead.update', 'ใส่บทก่อนโทรของ '.$l->company.' จากบรีฟ', $audit->diff($l, $before), $l->workspace_id, 'lead:'.$l->id);
        AiRun::here()->whereKey($d['run'] ?? 0)->where('lead_id', $l->id)->update(['verdict' => 'used', 'verdict_by' => $request->user()->id]);

        return Ui::done('บันทึกบทก่อนโทรแล้ว');
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    /** @return array{job: string, l: Lead, by: \App\Models\User, d: ?Deal, e: ?Email, text: string} */
    private function read(Request $request): array
    {
        $v = $request->validate(['job' => ['required', Rule::in(array_keys(AiRun::JOBS))], 'id' => ['required', 'integer'], 'text' => ['nullable', 'string', 'max:5000']]);
        $d = $v['job'] === 'deal' ? Deal::here()->alive()->with('lead')->findOrFail($v['id']) : null;
        $e = $v['job'] === 'mail' ? Email::here()->valid()->where('status', 'draft')->with('lead', 'contact', 'call')->findOrFail($v['id']) : null;
        $l = $d?->lead ?? $e?->lead ?? Lead::here()->findOrFail($v['id']);
        abort_unless($l->editableBy($request->user()), 403, 'ใช้ได้เฉพาะลีดที่ตัวเองดูแล');

        return ['job' => $v['job'], 'l' => $l, 'by' => $request->user(), 'd' => $d, 'e' => $e, 'text' => (string) ($v['text'] ?? '')];
    }

    private function find(int $id): AiRun
    {
        $r = AiRun::here()->with('lead', 'facts')->findOrFail($id);
        abort_unless($r->lead->editableBy(auth()->user()), 403);

        return $r;
    }

    private function answer(AiRun $r)
    {
        $r->loadMissing('lead', 'facts', 'deal');

        return response()->json(['ok' => $r->status !== 'failed', 'id' => $r->id, 'status' => $r->status, 'message' => $r->error, 'html' => $r->status === 'done' ? view('ai.'.$r->job, ['r' => $r, 'a' => $r->answer(), 'can' => true])->render() : null]);
    }

    private function try(\Closure $do)
    {
        try {
            return $do();
        } catch (AiFailed $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }
}
