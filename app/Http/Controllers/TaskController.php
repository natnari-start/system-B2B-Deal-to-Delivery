<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use App\Services\Audit;
use App\Services\CalendarService;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Ui\Status;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** ปฏิทิน 3 มุมมอง และคำสั่งของงานแต่ละชิ้น เวลาทั้งหมดเป็นเวลาไทย */
class TaskController extends Controller
{
    public function __construct(private CalendarService $calendar, private Audit $audit, private WorkspaceContext $ctx) {}

    public function index(Request $request)
    {
        $view = in_array(Ui::q('view'), ['week', 'month'], true) ? Ui::q('view') : 'list';
        $day = $this->day('d') ?? today();
        $q = $this->filtered($request)->with('lead', 'deal', 'assignee');
        $data = ['view' => $view, 'day' => $day, 'people' => $this->calendar->people(), 'team' => $request->user()->can(Permissions::LEADS), 'n' => $this->numbers($request)];
        if ($view === 'list') {
            if ($this->day('d')) {
                $data['groups'] = [[Ui::date($day, 'full'), 'info', $q->whereDate('starts_at', $day)->orderBy('starts_at')->limit(300)->get()]];
            } elseif (in_array(Ui::q('status'), ['done', 'cancelled'], true)) {
                $data['groups'] = [[Status::opts('task')[Ui::q('status')], 'muted', $q->orderByDesc('starts_at')->limit(100)->get()]];
            } else {
                $rows = $q->open()->orderBy('starts_at')->orderBy('id')->limit(500)->get();
                $in = fn (int $a, ?int $b) => $rows->filter(fn ($x) => $x->starts_at->gte(today()->addDays($a)) && ($b === null || $x->starts_at->lt(today()->addDays($b))));
                $data['groups'] = array_filter([['เลยกำหนด', 'danger', $rows->filter(fn ($x) => $x->starts_at->lt(today()))], ['วันนี้', 'info', $in(0, 1)], ['พรุ่งนี้', 'info', $in(1, 2)], ['7 วันข้างหน้า', 'muted', $in(2, 8)], ['หลังจากนั้น', 'muted', $in(8, null)]], fn ($g) => $g[2]->isNotEmpty());
            }
        } else {
            $from = ($view === 'week' ? $day->copy() : $day->copy()->startOfMonth())->startOfWeek(Carbon::MONDAY);
            $to = $view === 'week' ? $from->copy()->addDays(7) : $day->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->addDay()->startOfDay();
            if (Ui::q('status') === '') {
                $q->where('status', '<>', 'cancelled');
            }
            $data += ['from' => $from, 'to' => $to, 'days' => $q->where('starts_at', '>=', $from)->where('starts_at', '<', $to)->orderBy('starts_at')->limit(2000)->get()->groupBy(fn ($a) => $a->starts_at->toDateString())];
        }

        return view('tasks.index', $data);
    }

    public function show(int $task)
    {
        $a = $this->find($task);

        return view('tasks.show', ['a' => $a, 'can' => $a->editableBy(auth()->user()), 'people' => $this->calendar->people(), 'see' => auth()->user()->can(Permissions::LEADS)]);
    }

    /** ลิงก์จากแจ้งเตือน งานอาจอยู่คนละพื้นที่กับที่เปิดอยู่ */
    public function go(int $task)
    {
        $a = Activity::whereIn('workspace_id', $this->ctx->allowed()->keys())->findOrFail($task);
        $this->ctx->select($a->workspace_id);

        return redirect()->route('tasks.show', $a);
    }

    public function create(Request $request)
    {
        $u = $request->user();
        $see = $u->can(Permissions::LEADS);
        $deal = $see && ctype_digit(Ui::q('deal')) ? Deal::here()->alive()->with('lead')->find((int) Ui::q('deal')) : null;
        $lead = $deal?->lead ?? ($see && ctype_digit(Ui::q('lead')) ? Lead::here()->find((int) Ui::q('lead')) : null);

        return view('tasks.form', ['lead' => $lead, 'deal' => $deal, 'd' => ($this->day('d') ?? today())->max(today())->toDateString(), 'people' => $this->calendar->people(), 'leads' => $this->leads($u), 'deals' => $this->deals($u), 'type' => isset(Activity::TYPES[Ui::q('type')]) ? Ui::q('type') : ($lead ? 'call' : 'internal')]);
    }

    public function store(Request $request)
    {
        $u = $request->user();
        $d = $request->validate([
            'type' => ['required', Rule::in(array_keys(Activity::TYPES))], 'title' => ['required', 'string', 'max:300'], 'lead_id' => ['nullable', 'integer'], 'deal_id' => ['nullable', 'integer'],
            'assignee_id' => ['required', Rule::in(array_keys($this->calendar->people()))], 'kind' => ['required', 'in:team,agreed'], 'note' => ['nullable', 'string', 'max:3000'],
        ] + $this->when(), $this->messages(), $this->names());
        $bad = fn (string $f, string $m) => throw ValidationException::withMessages([$f => $m]);
        $deal = ($d['deal_id'] ?? null) ? Deal::here()->alive()->with('lead')->find($d['deal_id']) ?? $bad('deal_id', 'ไม่พบดีลนี้') : null;
        $lead = ($d['lead_id'] ?? null) ? Lead::here()->find($d['lead_id']) ?? $bad('lead_id', 'ไม่พบบริษัทนี้') : $deal?->lead;
        if ($deal && $deal->lead_id !== $lead->id) {
            $bad('deal_id', 'ดีลนี้เป็นของ '.$deal->lead->company.' ไม่ตรงกับบริษัทที่เลือก');
        }
        if ($lead && ! $lead->editableBy($u)) {
            $bad('lead_id', 'เพิ่มงานได้เฉพาะลีดที่ตัวเองดูแล');
        }
        [$label, , $contact, $must] = Activity::TYPES[$d['type']];
        if ($must && ! $deal) {
            $bad('deal_id', 'งาน'.$label.'ต้องเลือกดีล');
        }
        if ($contact && ! $lead) {
            $bad('lead_id', 'เลือกบริษัทที่จะติดต่อ');
        }
        $this->calendar->guard($d['type'], $lead);
        [$at, $time] = $this->at($d);
        $a = $this->calendar->create(['type' => $d['type'], 'title' => $d['title'], 'lead_id' => $lead?->id, 'deal_id' => $deal?->id, 'assignee_id' => (int) $d['assignee_id'], 'kind' => $contact ? $d['kind'] : 'team', 'note' => $d['note'] ?? null, 'starts_at' => $at, 'has_time' => $time]);
        $this->say('task.create', $a, 'เพิ่มงาน '.$a->title);

        return Ui::done('เพิ่มงานแล้ว', to: $deal ? route('deals.show', $deal) : ($lead ? route('leads.show', $lead) : route('tasks.index')));
    }

    public function start(int $task)
    {
        $a = $this->open($task);
        $this->calendar->guard($a->type, $a->lead, $a->contact);
        $a->update(['status' => 'doing']);

        return Ui::done('เริ่มทำแล้ว');
    }

    /** ทำเสร็จต้องใส่เวลาจริงและผลจริง */
    public function finish(Request $request, int $task)
    {
        $a = $this->open($task);
        $d = $request->validate(['actual_on' => ['required', 'date_format:Y-m-d'], 'actual_time' => ['required', 'date_format:H:i'], 'outcome' => ['required', 'string', 'max:3000']], ['actual_time.date_format' => 'ใส่เวลาแบบ 14:30'], ['actual_on' => 'วันที่ทำจริง', 'actual_time' => 'เวลาจริง', 'outcome' => 'ผลที่ได้']);
        $at = Carbon::createFromFormat('Y-m-d H:i', $d['actual_on'].' '.$d['actual_time'])->startOfMinute();
        if ($at->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages(['actual_time' => 'เวลาจริงเป็นอนาคต']);
        }
        $this->calendar->finish($a, $at, $d['outcome']);
        $this->say('task.done', $a, 'เสร็จงาน '.$a->title);

        return Ui::done('บันทึกผลแล้ว');
    }

    /** เลื่อนต้องใส่เหตุผล */
    public function move(Request $request, int $task)
    {
        $a = $this->open($task);
        $d = $request->validate($this->when() + ['reason' => ['required', 'string', 'max:300']], $this->messages(), $this->names());
        $this->calendar->guard($a->type, $a->lead, $a->contact, 'on');
        [$at, $time] = $this->at($d);
        if ($at->equalTo($a->starts_at)) {
            throw ValidationException::withMessages(['on' => 'วันและเวลาเหมือนเดิม']);
        }
        $this->calendar->move($a, $at, $time, $d['reason']);
        $this->say('task.move', $a, 'เลื่อนงาน '.$a->title.' ไป '.Ui::date($at, $time ? 'time' : 'short'), $d['reason']);

        return Ui::done('เลื่อนแล้ว');
    }

    public function assign(Request $request, int $task)
    {
        $a = $this->open($task);
        $to = (int) $request->validate(['assignee_id' => ['required', Rule::in(array_keys($this->calendar->people()))]], [], $this->names())['assignee_id'];
        if ($to !== $a->assignee_id) {
            $a->update(['assignee_id' => $to]);
            $this->calendar->tell($a);
            $this->say('task.assign', $a, 'มอบงาน '.$a->title.' ให้ '.$this->calendar->people()[$to]);
        }

        // ทีมสนับสนุนส่งงานต่อให้คนอื่นแล้วไม่เห็นงานนั้นอีก
        return Ui::done('มอบหมายแล้ว', to: route('tasks.index'));
    }

    public function cancel(Request $request, int $task)
    {
        $a = $this->open($task);
        $why = $request->validate(['note' => ['required', 'string', 'max:300']], [], ['note' => 'เหตุผล'])['note'];
        $this->calendar->cancel($a, $why);
        $this->say('task.cancel', $a, 'ยกเลิกงาน '.$a->title, $why);

        return Ui::done('ยกเลิกงานแล้ว');
    }

    /* ---------------- ใช้ร่วมกัน ---------------- */

    private function say(string $action, Activity $a, string $text, ?string $why = null): void
    {
        $this->audit->log($action, $text, $why ? ['note' => ['old' => null, 'new' => $why]] : [], $a->workspace_id, $a->lead_id ? 'lead:'.$a->lead_id : null);
    }

    private function day(string $k): ?Carbon
    {
        $s = Ui::q($k);

        return preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? Carbon::parse($s) : null;
    }

    private function base(Request $request)
    {
        return Activity::here()->alive()->seenBy($request->user());
    }

    private function filtered(Request $request)
    {
        $who = Ui::q('who') ?: 'me';

        return $this->base($request)->when($who === 'me', fn ($q) => $q->where('assignee_id', $request->user()->id))->when($who === 'none', fn ($q) => $q->whereNull('assignee_id'))->when(ctype_digit($who), fn ($q) => $q->where('assignee_id', (int) $who))
            ->when(isset(Activity::TYPES[Ui::q('type')]), fn ($q) => $q->where('type', Ui::q('type')))->when(isset(Status::opts('task')[Ui::q('status')]), fn ($q) => $q->where('status', Ui::q('status')));
    }

    private function numbers(Request $request): array
    {
        $q = fn () => $this->base($request)->where('assignee_id', $request->user()->id);

        return ['late' => $q()->open()->where('starts_at', '<', today())->count(), 'today' => $q()->open()->whereDate('starts_at', today())->count(), 'week' => $q()->open()->where('starts_at', '>=', today())->where('starts_at', '<', today()->addDays(7))->count(), 'done' => $q()->where('status', 'done')->where('actual_at', '>=', now()->startOfWeek())->count()];
    }

    private function find(int $id): Activity
    {
        return Activity::here()->alive()->seenBy(auth()->user())->with('lead', 'deal', 'contact', 'assignee', 'moves.user')->findOrFail($id);
    }

    private function open(int $id): Activity
    {
        $a = $this->find($id);
        abort_unless($a->editableBy(auth()->user()), 403, 'แก้ได้เฉพาะงานของตัวเองหรือลีดที่ดูแล');
        abort_unless($a->isOpen(), 409, 'งานนี้ปิดไปแล้ว');

        return $a;
    }

    /** @return array<int, string> */
    private function leads(User $u): array
    {
        return $u->can(Permissions::LEADS) ? Lead::here()->when(! $u->can(Permissions::MANAGE), fn ($q) => $q->where('owner_id', $u->id))->where('status', '<>', 'closed')->orderBy('company')->limit(2000)->pluck('company', 'id')->all() : [];
    }

    /** @return array<int, string> */
    private function deals(User $u): array
    {
        return $u->can(Permissions::LEADS) ? Deal::here()->alive()->where('status', '<>', 'lost')->with('lead')->when(! $u->can(Permissions::MANAGE), fn ($q) => $q->whereRelation('lead', 'owner_id', $u->id))->latest('id')->limit(1000)->get()->mapWithKeys(fn ($d) => [$d->id => $d->name.' ('.$d->lead->company.')'])->all() : [];
    }

    private function when(): array
    {
        return ['on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], 'time' => ['nullable', 'date_format:H:i']];
    }

    private function messages(): array
    {
        return ['on.after_or_equal' => 'วันต้องเป็นวันนี้หรือหลังจากนี้', 'time.date_format' => 'ใส่เวลาแบบ 14:30'];
    }

    private function names(): array
    {
        return ['type' => 'ชนิดงาน', 'title' => 'ชื่องาน', 'on' => 'วันที่', 'time' => 'เวลา', 'assignee_id' => 'ผู้รับผิดชอบ', 'lead_id' => 'บริษัท', 'deal_id' => 'ดีล', 'reason' => 'เหตุผลที่เลื่อน'];
    }

    /** @return array{0: Carbon, 1: bool} */
    private function at(array $d): array
    {
        $t = $d['time'] ?? null;

        return [Carbon::createFromFormat('Y-m-d H:i', $d['on'].' '.($t ?: '00:00'))->startOfMinute(), (bool) $t];
    }
}
