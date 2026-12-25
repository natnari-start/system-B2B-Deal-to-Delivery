<?php

namespace App\Http\Controllers;

use App\Models\Call;
use App\Models\Email;
use App\Models\Lead;
use App\Services\Audit;
use App\Services\ContactLog;
use App\Services\DoNotContact;
use App\Services\Email\Postman;
use App\Services\Email\SalesMail;
use App\Services\PhotoStore;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmailController extends Controller
{
    /** เซิร์ฟเวอร์อีเมลส่วนใหญ่ไม่รับฉบับที่ใหญ่กว่านี้ */
    private const TOTAL = 10 * 1024 * 1024;

    public function __construct(private SalesMail $mail, private DoNotContact $dnc, private Audit $audit) {}

    public function index(Request $request)
    {
        $q = Ui::q('q');
        $rows = Email::here()->with('lead', 'author')->when(Ui::q('k') === 'void', fn ($x) => $x->whereNotNull('voided_at'), fn ($x) => $x->valid())
            ->when(Ui::q('k') === 'draft', fn ($x) => $x->where('status', '<>', 'sent'))->when(Ui::q('k') === 'sent', fn ($x) => $x->where('status', 'sent'))->when(Ui::q('k') === 'todo', fn ($x) => $x->where('status', 'draft')->whereHas('items', fn ($i) => $i->where('kind', 'todo')))
            ->when(Ui::q('by') === 'me', fn ($x) => $x->where('created_by', $request->user()->id))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('subject', 'like', Ui::like($q))->orWhere('to_name', 'like', Ui::like($q))->orWhereHas('lead', fn ($l) => $l->where('company', 'like', Ui::like($q)))))
            ->orderByRaw("case when status = 'sent' then 1 else 0 end")->orderByDesc('sent_at')->orderByDesc('id')->paginate(Ui::perPage());
        $n = ['draft' => Email::here()->valid()->where('status', '<>', 'sent')->count(), 'todo' => Email::here()->valid()->where('status', 'draft')->whereHas('items', fn ($i) => $i->where('kind', 'todo'))->count(), 'month' => Email::here()->valid()->where('status', 'sent')->where('sent_at', '>=', now()->startOfMonth())->count()];

        return view('emails.index', ['rows' => $rows, 'n' => $n]);
    }

    public function panel(int $email)
    {
        $e = $this->find($email);

        return view('emails.panel', ['e' => $e, 'can' => $e->lead->editableBy(auth()->user())]);
    }

    /** ร่างใหม่ จากสายที่บันทึกไว้ หรือเริ่มจากหน้าลีด */
    public function store(Request $request, int $lead)
    {
        $l = Lead::here()->findOrFail($lead);
        abort_unless($l->editableBy($request->user()), 403, 'เขียนได้เฉพาะลีดที่ตัวเองดูแล');
        $this->dnc->guard($l);
        if ($id = $request->input('call_id')) {
            $c = Call::here()->valid()->where('lead_id', $l->id)->findOrFail((int) $id);
            $e = Email::where('call_id', $c->id)->valid()->where('status', 'draft')->first() ?? $this->mail->fromCall($c); // กดซ้ำได้ร่างเดิม
        } else {
            $c = $l->contacts()->where('is_blocked', false)->whereNotNull('email')->first();
            $e = Email::create($this->mail->to($c) + ['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'body' => 'เรียน '.($c?->name ?? '')."\n\n\n\nขอแสดงความนับถือ\n".$request->user()->name, 'created_by' => $request->user()->id]);
        }

        return Ui::done('เปิดร่างแล้ว ตรวจก่อนส่งทุกครั้ง', to: route('emails.show', $e));
    }

    public function show(int $email)
    {
        $e = $this->find($email);
        $can = $e->lead->editableBy(auth()->user());
        $edit = $can && $e->open() && ! $e->lead->dnc_at && ! $e->lead->trashed();

        return view($edit ? 'emails.form' : 'emails.show', ['e' => $e, 'l' => $e->lead->load('contacts'), 'can' => $can, 'on' => Postman::on(), 'foot' => $this->mail->foot($e), 'plain' => $this->mail->plain($e), 'missing' => $this->mail->missing($e)]);
    }

    /** ปุ่มเดียวกันทั้ง บันทึกร่าง ส่ง และบันทึกว่าส่งแล้ว สิ่งที่พิมพ์ถูกเก็บก่อนเสมอ */
    public function update(Request $request, PhotoStore $photos, int $email)
    {
        $e = $this->draft($email);
        $do = $request->validate(['do' => ['required', 'in:save,send,self']])['do'];
        $this->save($request, $photos, $e);
        if ($do === 'save') {
            return Ui::done('บันทึกร่างแล้ว');
        }
        $e->refresh()->load('contact', 'lead', 'items');
        if ($m = $this->mail->missing($e)) {
            return Ui::fail('ยังส่งไม่ได้: '.implode(', ', $m));
        }
        if ($do === 'self') {
            $d = $request->validate(['sent_on' => ['required', 'date_format:Y-m-d'], 'sent_time' => ['required', 'date_format:H:i']], [], ['sent_on' => 'วันที่ส่ง', 'sent_time' => 'เวลาที่ส่ง']);
            $at = Carbon::createFromFormat('Y-m-d H:i', $d['sent_on'].' '.$d['sent_time'])->startOfMinute();
            if ($at->gt(now()->addMinutes(5))) {
                throw ValidationException::withMessages(['sent_time' => 'เวลาที่ส่งเป็นอนาคต']);
            }
            $this->mail->sentBySelf($e, $request->user(), $at);

            return Ui::done('บันทึกว่าส่งแล้ว', to: route('emails.show', $e));
        }
        if ($e->contact->mail_ok !== 'yes' && ! $request->boolean('sure')) {
            throw ValidationException::withMessages(['sure' => 'ยังไม่มีบันทึกว่าลูกค้าอนุญาต ติ๊กยืนยันก่อนส่ง']);
        }
        $error = $this->mail->send($e, $request->user());

        return $error ? Ui::fail('ยังไม่ได้ส่ง: '.$error) : Ui::done('ส่งถึง '.$e->contact->name.' แล้ว', to: route('emails.show', $e));
    }

    /** ทิ้งร่าง ฉบับที่ส่งแล้วทำไม่ได้ */
    public function destroy(int $email)
    {
        $e = $this->draft($email);
        $this->mail->dropFiles($e);
        $e->delete();

        return Ui::done('ทิ้งร่างแล้ว', to: route('leads.show', $e->lead_id));
    }

    /** บันทึกว่าส่งแล้วโดยกดผิด ฉบับที่ระบบส่งจริงยกเลิกไม่ได้ */
    public function void(Request $request, int $email, ContactLog $log)
    {
        $e = $this->find($email);
        abort_unless($e->lead->editableBy($request->user()), 403);
        abort_unless($e->status === 'sent' && $e->sent_via === 'self' && ! $e->voided_at, 409, 'ฉบับนี้ส่งออกจากระบบแล้ว ยกเลิกไม่ได้');
        $why = $request->validate(['note' => ['required', 'string', 'max:300']], [], ['note' => 'เหตุผล'])['note'];
        $e->update(['voided_at' => now(), 'voided_by' => $request->user()->id, 'void_note' => $why]);
        $log->sync($e->lead);
        $this->audit->log('email.void', 'ยกเลิกบันทึกอีเมลเรื่อง '.$e->subject, ['note' => ['old' => null, 'new' => $why]], $e->workspace_id, 'lead:'.$e->lead_id);

        return Ui::done('ยกเลิกบันทึกแล้ว');
    }

    public function file(int $email, int $item)
    {
        $i = $this->find($email)->items()->whereNotNull('file_path')->findOrFail($item);
        abort_unless(Storage::disk('local')->exists($i->file_path), 404);

        return Storage::disk('local')->download($i->file_path, $i->label, ['X-Content-Type-Options' => 'nosniff']);
    }

    /* ---------------- หน้าสำหรับลูกค้า ไม่ต้องเข้าสู่ระบบ ---------------- */

    /** เปิดลิงก์อย่างเดียวยังไม่มีผล เพราะตัวสแกนอีเมลเปิดลิงก์แทนคนได้ */
    public function stop(string $token)
    {
        $e = Email::where('token', $token)->whereNotNull('to_email')->first();

        return $e ? view('emails.stop', ['token' => $token, 'done' => (bool) $this->dnc->hits([], [$e->to_email], null, $e->workspace_id)]) : abort(404);
    }

    public function doStop(Request $request, string $token)
    {
        $e = Email::where('token', $token)->whereNotNull('to_email')->first() ?? abort(404);
        $this->mail->stop($e);

        return $request->input('List-Unsubscribe') === 'One-Click' ? response('OK') : redirect()->route('stop.show', $token);
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    private function find(int $id): Email
    {
        return Email::here()->with('lead', 'contact', 'items', 'call', 'author', 'sender')->findOrFail($id);
    }

    private function draft(int $id): Email
    {
        $e = $this->find($id);
        abort_unless($e->lead->editableBy(auth()->user()), 403, 'แก้ได้เฉพาะลีดที่ตัวเองดูแล');
        abort_unless($e->open(), 409, 'ฉบับนี้ส่งแล้วหรือกำลังส่ง แก้ไขไม่ได้');
        $this->dnc->guard($e->lead);

        return $e;
    }

    private function save(Request $request, PhotoStore $photos, Email $e): void
    {
        $d = $request->validate([
            'contact_id' => ['nullable', Rule::exists('contacts', 'id')->where('lead_id', $e->lead_id)], 'subject' => ['nullable', 'string', 'max:200', 'not_regex:/[\r\n]/'], 'body' => ['nullable', 'string', 'max:20000'],
            'links' => ['nullable', 'array', 'max:15'], 'links.*.label' => ['nullable', 'string', 'max:200'], 'links.*.url' => ['nullable', 'string', 'max:500', 'regex:#^https?://[^\s]+$#i'],
            'todo' => ['nullable', 'string', 'max:2000'], 'keep' => ['nullable', 'array'], 'keep.*' => ['integer'],
            'files' => ['nullable', 'array', 'max:5'], 'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ] + CallController::followRules($e->follow_on), ['links.*.url.regex' => 'ลิงก์ต้องขึ้นต้นด้วย http หรือ https', 'files.*.mimes' => 'แนบได้เฉพาะรูปหรือ PDF', 'files.*.max' => 'แต่ละไฟล์ต้องไม่เกิน 10 MB', 'files.max' => 'แนบได้ครั้งละไม่เกิน 5 ไฟล์'] + CallController::followMessages(), ['subject' => 'หัวเรื่อง', 'body' => 'เนื้อหา', 'contact_id' => 'ผู้รับ']);
        $files = $request->file('files', []);
        $stay = $e->items->whereNotNull('file_path')->whereIn('id', $d['keep'] ?? []);
        if ($stay->sum('size') + array_sum(array_map(fn ($f) => $f->getSize(), $files)) > self::TOTAL) {
            throw ValidationException::withMessages(['files' => 'ไฟล์แนบรวมกันต้องไม่เกิน 10 MB ไฟล์ใหญ่ให้ใส่เป็นลิงก์แทน']);
        }
        DB::transaction(function () use ($d, $files, $stay, $e, $photos) {
            $c = ($d['contact_id'] ?? null) ? $e->lead->contacts()->find($d['contact_id']) : null;
            $e->update($this->mail->to($c) + ['subject' => $d['subject'] ?? null, 'body' => $d['body'] ?? null] + CallController::follow($d));
            $gone = $e->items->whereNotNull('file_path')->whereNotIn('id', $stay->pluck('id'));
            $e->items()->whereNotIn('id', $stay->pluck('id'))->delete();
            $disk = Storage::disk('local');
            DB::afterCommit(fn () => $disk->delete($gone->pluck('file_path')->all()));
            foreach ($files as $f) {
                $pdf = $f->getMimeType() === 'application/pdf';
                $bytes = (string) file_get_contents($f->getRealPath());
                $bytes = $pdf ? $bytes : $photos->redraw($bytes, 2000, 'files');
                $path = 'mail/'.now()->format('Ym').'/'.Str::random(40).($pdf ? '.pdf' : '.jpg');
                $disk->put($path, $bytes);
                DB::afterRollBack(fn () => $disk->delete($path));
                $name = preg_replace('/[\x00-\x1f"\/\\\\]+/u', '', pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
                $e->items()->create(['kind' => 'ready', 'label' => mb_substr($name, 0, 180).($pdf ? '.pdf' : '.jpg'), 'file_path' => $path, 'file_mime' => $pdf ? 'application/pdf' : 'image/jpeg', 'size' => strlen($bytes)]);
            }
            foreach ($d['links'] ?? [] as $x) {
                if (! empty($x['url'])) {
                    $e->items()->create(['kind' => 'ready', 'label' => ($x['label'] ?? '') ?: parse_url($x['url'], PHP_URL_HOST), 'url' => $x['url']]);
                }
            }
            foreach (array_slice(array_filter(array_map('trim', preg_split('/\R/u', (string) ($d['todo'] ?? '')))), 0, 20) as $t) {
                $e->items()->create(['kind' => 'todo', 'label' => mb_substr($t, 0, 200)]);
            }
        });
    }
}
