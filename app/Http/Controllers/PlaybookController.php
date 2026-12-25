<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Deal;
use App\Models\PlaybookBlocker;
use App\Models\PlaybookSection;
use App\Models\PlaybookVersion;
use App\Services\Playbook\Markdown;
use App\Services\Playbook\Notion;
use App\Services\Playbook\Playbook;
use App\Services\Playbook\PlaybookFailed;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** คู่มือขาย ทุกคนในพื้นที่อ่านได้ แก้ร่างและเผยแพร่ได้ตามสิทธิ์แคตตาล็อก */
class PlaybookController extends Controller
{
    public function __construct(private Playbook $book, private WorkspaceContext $ctx) {}

    public function index(Request $request)
    {
        $v = $this->version();
        $edit = $request->user()->can(Permissions::CATALOG);

        return view('playbook.index', ['v' => $v, 'live' => $this->book->live(), 'edit' => $edit, 'draft' => $edit ? $this->book->draft() : null, 'body' => $v->sections->mapWithKeys(fn ($s) => [$s->item => Str::limit(Markdown::plain((string) preg_replace('/^#.*$/m', '', $s->body)), 150)])]);
    }

    public function section(string $section)
    {
        $v = $this->version();

        return view('playbook.section', ['v' => $v, 'live' => $this->book->live(), 'k' => $section, 's' => $v->sections->firstWhere('item', $section), 'html' => Markdown::html((string) $v->sections->firstWhere('item', $section)?->body), 'blockers' => $v->blockers->filter(fn ($b) => (PlaybookVersion::BLOCKER[$b->item] ?? null) === $section)]);
    }

    public function blockers()
    {
        return view('playbook.blockers', ['v' => $this->version(), 'live' => $this->book->live()]);
    }

    public function versions()
    {
        $rows = PlaybookVersion::here()->where('no', '>', 0)->with('author', 'sections', 'blockers')->orderByDesc('no')->paginate(20);
        $all = PlaybookVersion::here()->whereIn('no', $rows->map(fn ($v) => $v->base_no)->filter())->with('sections', 'blockers')->get()->keyBy('no');

        return view('playbook.versions', ['rows' => $rows, 'live' => $this->book->live(), 'diff' => $rows->mapWithKeys(fn ($v) => [$v->no => $v->base_no ? $this->names($v->changedFrom($all->get($v->base_no))) : []])]);
    }

    /* ---------------- ร่าง ---------------- */

    public function draft()
    {
        $d = $this->book->draft();

        return view('playbook.draft', ['d' => $d, 'live' => $this->book->live(), 'changed' => $d ? $d->changedFrom($this->book->live()) : [], 'names' => $d ? $this->names($d->changedFrom($this->book->live())) : [], 'links' => $this->links(), 'notion' => Notion::on(), 'spaces' => $this->ctx->allowed()->except($this->ctx->id())->pluck('name', 'id')->all()]);
    }

    public function start()
    {
        $this->book->start();

        return Ui::done('เปิดร่างแล้ว ทีมยังเห็นฉบับเดิมจนกว่าจะเผยแพร่', to: route('playbook.draft'));
    }

    public function discard()
    {
        $this->book->discard();

        return Ui::done('ทิ้งร่างแล้ว', to: route('playbook.index'));
    }

    public function edit(string $section)
    {
        return $this->form($section, null);
    }

    public function update(Request $request, string $section)
    {
        $s = $this->row('sections', $section);
        $d = $request->validate(['rev' => ['required', 'integer'], 'body' => ['required', 'string', 'max:'.Playbook::CHARS]], [], ['body' => 'เนื้อหา']);
        if (! $s || ! $this->book->save($s, (int) $d['rev'], ['body' => trim(str_replace("\r\n", "\n", $d['body']))])) {
            return $this->clash($request, fn () => $this->form($section, $s?->refresh()));
        }

        return Ui::done('บันทึกหมวด'.PlaybookVersion::SECTIONS[$section][0].'ลงร่างแล้ว', to: route('playbook.draft'));
    }

    public function editBlocker(string $blocker)
    {
        return $this->blockerForm($blocker, null);
    }

    public function updateBlocker(Request $request, string $blocker)
    {
        $b = $this->row('blockers', $blocker);
        $d = $request->validate(['rev' => ['required', 'integer'], 'approach' => ['required', 'string', 'max:3000'], 'questions' => ['nullable', 'string', 'max:2000'], 'next_step' => ['required', 'string', 'max:300'], 'next_type' => ['required', Rule::in(array_keys(Activity::TYPES))], 'days' => ['required', 'integer', 'between:0,365']],
            [], ['approach' => 'วิธีที่จะใช้', 'questions' => 'คำถาม', 'next_step' => 'งานถัดไป', 'next_type' => 'ชนิดงาน', 'days' => 'จำนวนวัน']);
        $rev = (int) $d['rev'];
        unset($d['rev']);
        if (! $b || ! $this->book->save($b, $rev, $d)) {
            return $this->clash($request, fn () => $this->blockerForm($blocker, $b?->refresh()));
        }

        return Ui::done('บันทึกแนวทาง '.Deal::BLOCKERS[$blocker].' ลงร่างแล้ว', to: route('playbook.draft').'#blockers');
    }

    public function preview(Request $request)
    {
        return response()->json(['html' => Markdown::html(mb_substr((string) $request->input('body'), 0, Playbook::CHARS))]);
    }

    public function publish(Request $request)
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:300']], [], ['note' => 'แก้อะไรไป'])['note'] ?? null;

        return $this->try(fn () => Ui::done('เผยแพร่ฉบับที่ '.$this->book->publish($note)->no.' แล้ว ทีมเห็นทันที', to: route('playbook.index')));
    }

    public function restore(int $no)
    {
        return $this->try(fn () => Ui::done('ใช้เนื้อหาของฉบับที่ '.$no.' แล้ว เป็นฉบับที่ '.$this->book->restore($no)->no, to: route('playbook.index')));
    }

    /** ดึงจาก Notion ลงร่าง เผยแพร่เองทีหลัง */
    public function import(Request $request, Notion $notion)
    {
        $keys = array_keys(PlaybookVersion::SECTIONS);
        $d = $request->validate(['link' => ['required', 'array:'.implode(',', $keys)], 'link.*' => ['nullable', 'string', 'max:500', fn ($a, $v, $fail) => Notion::pageId((string) $v) ?: $fail('ลิงก์นี้ไม่ใช่หน้าใน Notion')]]);
        $links = array_filter(array_map(fn ($x) => trim((string) $x), $d['link']));
        if (! $links) {
            throw ValidationException::withMessages(['link.screen' => 'ใส่ลิงก์อย่างน้อย 1 หมวด']);
        }
        $this->ctx->current()->forceFill(['playbook_links' => json_encode($links, JSON_UNESCAPED_SLASHES)])->save();

        return $this->try(function () use ($links, $notion) {
            $lost = array_sum($this->book->import($links, $notion));

            return Ui::done('นำเข้า '.count($links).' หมวดลงร่างแล้ว'.($lost ? ' มี '.$lost.' ชิ้นที่ไม่ได้มา เช่น รูปหรือหน้าย่อยที่ไม่ได้แชร์' : '').' ตรวจแล้วค่อยเผยแพร่', to: route('playbook.draft'));
        });
    }

    public function copy(Request $request)
    {
        $id = (int) $request->validate(['from' => ['required', Rule::in($this->ctx->allowed()->except($this->ctx->id())->modelKeys())]], [], ['from' => 'พื้นที่ต้นทาง'])['from'];

        return $this->try(function () use ($id) {
            $this->book->copyFrom($this->ctx->allowed()->get($id));

            return Ui::done('คัดลอกมาเป็นร่างแล้ว ตรวจแล้วค่อยเผยแพร่', to: route('playbook.draft'));
        });
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    private function try(\Closure $do)
    {
        try {
            return $do();
        } catch (PlaybookFailed $e) {
            return Ui::fail($e->getMessage());
        }
    }

    /** ฉบับที่ขอดู ไม่ระบุ = ฉบับที่ใช้อยู่ */
    private function version(): PlaybookVersion
    {
        $n = Ui::q('v');
        if ($n === '') {
            return $this->book->live();
        }

        return (ctype_digit($n) ? $this->book->no((int) $n) : null) ?? abort(404);
    }

    private function row(string $rel, string $item): PlaybookSection|PlaybookBlocker|null
    {
        return $this->book->draft()?->{$rel}->firstWhere('item', $item);
    }

    private function form(string $k, ?PlaybookSection $theirs)
    {
        $s = $theirs ?? $this->row('sections', $k);

        return $s ? view('playbook.edit', ['k' => $k, 's' => $s, 'theirs' => $theirs]) : redirect()->route('playbook.draft');
    }

    private function blockerForm(string $k, ?PlaybookBlocker $theirs)
    {
        $b = $theirs ?? $this->row('blockers', $k);

        return $b ? view('playbook.edit-blocker', ['k' => $k, 'b' => $b, 'theirs' => $theirs]) : redirect()->route('playbook.draft');
    }

    /** มีคนแก้ร่างไปก่อน แสดงของทั้งสองฝั่ง ไม่ทับ */
    private function clash(Request $request, \Closure $view)
    {
        if (! $this->book->draft()) {
            return redirect()->route('playbook.draft')->with('error', 'ร่างนี้ถูกเผยแพร่หรือทิ้งไปแล้ว เปิดร่างใหม่แล้วแก้อีกครั้ง');
        }
        $request->session()->now('_old_input', $request->except('rev', '_token', '_method'));

        return response($view());
    }

    /** @return array<int, string> */
    private function names(array $keys): array
    {
        return array_map(fn ($k) => str_starts_with($k, 's:') ? PlaybookVersion::SECTIONS[substr($k, 2)][0] ?? $k : 'จุดติด '.(Deal::BLOCKERS[substr($k, 2)] ?? $k), $keys);
    }

    /** @return array<string, string> */
    private function links(): array
    {
        return array_filter((array) json_decode((string) $this->ctx->current()?->playbook_links, true), 'is_string');
    }
}
