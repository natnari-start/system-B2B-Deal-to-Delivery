<?php

namespace App\Http\Controllers;

use App\Models\DealCheck;
use App\Models\Fact;
use App\Models\Lead;
use App\Models\Source;
use App\Services\Audit;
use App\Services\Evidence\WebReader;
use App\Services\Evidence\WebReadFailed;
use App\Services\LeadService;
use App\Services\PhotoStore;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** แหล่งข้อมูลและหลักฐานของลีด ดูได้ทั้งทีม เพิ่มและอนุมัติได้เฉพาะคนที่แก้ลีดนั้นได้ */
class EvidenceController extends Controller
{
    public function __construct(private Audit $audit, private LeadService $leads) {}

    /* ---------------- แหล่งข้อมูล ---------------- */

    public function fetch(Request $request, WebReader $web, int $lead)
    {
        $l = $this->lead($lead);
        $url = $request->validate(['url' => ['required', 'string', 'max:500']], [], ['url' => 'ลิงก์'])['url'];
        try {
            $r = $web->read($url);
        } catch (WebReadFailed $e) {
            throw ValidationException::withMessages(['url' => $e->getMessage()]);
        }
        if (mb_strlen($r['url']) > 500) {
            throw ValidationException::withMessages(['url' => 'ลิงก์ปลายทางยาวเกินไป']);
        }
        $s = Source::create(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'kind' => 'web', 'title' => $r['title'], 'url' => $r['url'], 'body' => $r['text'], 'seen_on' => today(), 'created_by' => auth()->id()]);
        $this->audit->log('source.fetch', 'ดึงเว็บ '.$s->title, [], $l->workspace_id, 'lead:'.$l->id);

        return Ui::done('ดึงมาแล้ว อ่านแล้วตัดส่วนที่ไม่ใช้ออก ก่อนกดอนุมัติ', to: route('sources.show', $s));
    }

    public function store(Request $request, PhotoStore $photos, int $lead)
    {
        $l = $this->lead($lead);
        $d = $this->read($request) + ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'created_by' => auth()->id()];
        $f = $request->validate(['file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:12288']], ['file.mimes' => 'แนบได้เฉพาะรูปหรือ PDF', 'file.max' => 'ไฟล์ต้องไม่เกิน 12 MB'], ['file' => 'ไฟล์'])['file'] ?? null;
        if (! $f && ! $d['body'] && ! $d['url']) {
            throw ValidationException::withMessages(['body' => 'ใส่ข้อความ ลิงก์ หรือไฟล์อย่างน้อย 1 อย่าง']);
        }
        if ($f) {
            $pdf = $f->getMimeType() === 'application/pdf';
            $bytes = (string) file_get_contents($f->getRealPath());
            $d['file_path'] = 'sources/'.now()->format('Ym').'/'.Str::random(40).($pdf ? '.pdf' : '.jpg');
            $d['file_name'] = mb_substr($f->getClientOriginalName(), 0, 160);
            Storage::disk('local')->put($d['file_path'], $pdf ? $bytes : $photos->redraw($bytes, 1800, 'file'));
        }
        $s = Source::create($d);
        $this->audit->log('source.create', 'เพิ่มแหล่งข้อมูล '.$s->title, [], $l->workspace_id, 'lead:'.$l->id);

        return Ui::done('เพิ่มแหล่งข้อมูลแล้ว ตรวจแล้วกดอนุมัติ', to: route('sources.show', $s));
    }

    public function show(int $source)
    {
        $s = Source::here()->with('lead', 'decider')->findOrFail($source);
        abort_unless($s->lead, 404);

        return view('leads.source', ['s' => $s, 'l' => $s->lead, 'can' => $s->lead->editableBy(auth()->user()), 'facts' => Fact::where('source_id', $s->id)->with('author', 'source')->orderBy('id')->get()]);
    }

    public function update(Request $request, int $source)
    {
        $s = $this->draft($source);
        $s->update($this->read($request));

        return Ui::done('บันทึกร่างแล้ว');
    }

    public function approve(Request $request, int $source)
    {
        $s = $this->draft($source);
        if ($request->has('title')) {
            $s->update($this->read($request)); // กดอนุมัติจากฟอร์มเดียวกัน ค่าที่เพิ่งแก้ต้องไม่หาย
        }
        // เงื่อนไขอยู่ในคำสั่งเดียว สองคนกดพร้อมกันสำเร็จคนเดียว
        $n = Source::whereKey($s->id)->where('status', 'draft')->update(['status' => 'ok', 'decided_by' => auth()->id(), 'decided_at' => now()]);
        if ($n) {
            $this->leads->refresh($s->lead);
            $this->audit->log('source.approve', 'อนุมัติแหล่งข้อมูล '.$s->title, [], $s->workspace_id, 'lead:'.$s->lead_id);
        }

        return Ui::done('อนุมัติแล้ว เลือกข้อความสำคัญมาเก็บเป็นหลักฐานได้', to: route('sources.show', $s));
    }

    /** ร่างลบทิ้งได้ อนุมัติแล้วเลิกใช้ได้พร้อมเหตุผล หลักฐานที่อ้างแหล่งนี้หยุดนับทันที */
    public function drop(Request $request, int $source)
    {
        $s = $this->source($source);
        if ($s->status === 'draft') {
            if ($s->file_path) {
                Storage::disk('local')->delete($s->file_path);
            }
            $s->delete();
            $this->audit->log('source.delete', 'ลบร่าง '.$s->title, [], $s->workspace_id, 'lead:'.$s->lead_id);

            return Ui::done('ลบร่างแล้ว', to: route('leads.show', $s->lead_id).'#evidence');
        }
        $why = $request->validate(['note' => ['required', 'string', 'max:300']], [], ['note' => 'เหตุผล'])['note'];
        $s->update(['status' => 'dropped', 'decided_by' => auth()->id(), 'decided_at' => now(), 'decided_note' => $why]);
        $this->leads->refresh($s->lead);
        $this->audit->log('source.drop', 'เลิกใช้แหล่งข้อมูล '.$s->title, ['note' => ['old' => null, 'new' => $why]], $s->workspace_id, 'lead:'.$s->lead_id);

        return Ui::done('เลิกใช้แล้ว หลักฐานจากแหล่งนี้หยุดนับ');
    }

    public function file(int $source)
    {
        $s = Source::here()->whereNotNull('file_path')->findOrFail($source);
        abort_unless(Storage::disk('local')->exists($s->file_path), 404);

        return Storage::disk('local')->download($s->file_path, $s->file_name ?: basename($s->file_path), ['X-Content-Type-Options' => 'nosniff']);
    }

    /* ---------------- หลักฐาน ---------------- */

    public function addFact(Request $request, int $lead)
    {
        $l = $this->lead($lead);
        $d = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Fact::KINDS))], 'text' => ['required', 'string', 'max:2000'],
            'source_id' => ['nullable', 'required_if:kind,source', Rule::exists('sources', 'id')->where('lead_id', $l->id)->where('status', 'ok')],
            'said_by' => ['nullable', 'required_if:kind,customer', 'string', 'max:160'], 'said_via' => ['nullable', 'required_if:kind,customer', Rule::in(array_keys(Fact::VIA))],
            'happened_on' => ['nullable', 'required_if:kind,customer', 'date_format:Y-m-d', 'before_or_equal:today'],
            'replaces_id' => ['nullable', Rule::exists('facts', 'id')->where('lead_id', $l->id)->whereNull('ended_at')],
        ], ['source_id.required_if' => 'เลือกแหล่งข้อมูลที่อนุมัติแล้ว', 'source_id.exists' => 'แหล่งข้อมูลนี้ยังไม่อนุมัติ', 'said_by.required_if' => 'ใส่ชื่อคนที่พูด', 'said_via.required_if' => 'เลือกช่องทาง', 'happened_on.required_if' => 'ใส่วันที่พูด', 'replaces_id.exists' => 'หลักฐานชิ้นเดิมถูกแทนไปแล้ว รีเฟรชหน้าแล้วลองใหม่'],
            ['kind' => 'ชนิด', 'text' => 'ข้อความ', 'happened_on' => 'วันที่']);
        // ช่องของชนิดอื่นไม่เก็บ ไม่งั้นข้อสันนิษฐานจะดูเหมือนมีที่มา
        $d = ['kind' => $d['kind'], 'text' => $d['text'], 'replaces_id' => $d['replaces_id'] ?? null, 'source_id' => $d['kind'] === 'source' ? $d['source_id'] : null,
            'said_by' => $d['kind'] === 'customer' ? $d['said_by'] : null, 'said_via' => $d['kind'] === 'customer' ? $d['said_via'] : null, 'happened_on' => $d['kind'] === 'customer' ? $d['happened_on'] : null];
        DB::transaction(function () use ($l, $d) {
            if ($d['replaces_id']) {
                Fact::whereKey($d['replaces_id'])->update(['ended_at' => now(), 'ended_note' => 'มีข้อมูลใหม่กว่า']);
            }
            $f = Fact::create($d + ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'created_by' => auth()->id()]);
            if ($f->replaces_id && $f->kind === 'customer') {
                DealCheck::where('fact_id', $f->replaces_id)->update(['fact_id' => $f->id, 'text' => Str::limit($f->text, 490)]); // ดีลที่อ้างชิ้นเดิมย้ายมาชิ้นใหม่
            }
            $this->leads->refresh($l);
            $this->audit->log('fact.create', ($d['replaces_id'] ? 'แทนหลักฐานเดิม' : 'เพิ่มหลักฐาน').' ('.Fact::KINDS[$d['kind']][0].') '.Str::limit($d['text'], 120), [], $l->workspace_id, 'lead:'.$l->id);
        });

        return Ui::done('เก็บหลักฐานแล้ว');
    }

    public function endFact(Request $request, int $lead, int $fact)
    {
        $l = $this->lead($lead);
        $f = Fact::where('lead_id', $l->id)->whereNull('ended_at')->findOrFail($fact);
        $why = $request->validate(['note' => ['required', 'string', 'max:300']], [], ['note' => 'เหตุผล'])['note'];
        $f->update(['ended_at' => now(), 'ended_note' => $why]);
        $this->leads->refresh($l);
        $this->audit->log('fact.end', 'เลิกใช้หลักฐาน '.Str::limit($f->text, 120), ['note' => ['old' => null, 'new' => $why]], $l->workspace_id, 'lead:'.$l->id);

        return Ui::done('เลิกใช้แล้ว ยังเปิดดูย้อนหลังได้');
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    private function lead(int $id): Lead
    {
        $l = Lead::here()->findOrFail($id);
        abort_unless($l->editableBy(auth()->user()), 403, 'แก้ได้เฉพาะลีดที่ตัวเองดูแล');

        return $l;
    }

    private function source(int $id): Source
    {
        $s = Source::here()->with('lead')->findOrFail($id);
        abort_unless($s->lead, 404);
        abort_unless($s->lead->editableBy(auth()->user()), 403, 'แก้ได้เฉพาะลีดที่ตัวเองดูแล');

        return $s;
    }

    private function draft(int $id): Source
    {
        $s = $this->source($id);
        abort_unless($s->status === 'draft', 409, 'แหล่งข้อมูลนี้อนุมัติแล้ว แก้ไขไม่ได้');

        return $s;
    }

    private function read(Request $request): array
    {
        return $request->validate(['kind' => ['required', Rule::in(array_keys(Source::KINDS))], 'title' => ['required', 'string', 'max:200'], 'url' => ['nullable', 'string', 'max:500', 'regex:#^https?://[^\s]+$#i'], 'seen_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'body' => ['nullable', 'string', 'max:20000']],
            ['url.regex' => 'ลิงก์ต้องขึ้นต้นด้วย http หรือ https'], ['kind' => 'ชนิด', 'title' => 'ชื่อแหล่งข้อมูล', 'url' => 'ลิงก์', 'seen_on' => 'วันที่เปิดดู', 'body' => 'ข้อความ']) + ['url' => null, 'body' => null];
    }
}
