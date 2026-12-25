<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Source;
use App\Models\User;
use App\Models\WebInquiry;
use App\Services\DemoData;
use App\Services\Email\Postman;
use App\Services\ReportService;
use App\Services\WorkspaceContext;
use App\Support\DbBackup;
use App\Support\Guide;
use App\Support\Permissions;
use App\Support\Privacy;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const COLORS = ['owner' => '#b45309', 'manager' => '#7c3aed', 'sales' => '#1F6FEB', 'support' => '#0f766e'];

    public function __construct(private ReportService $reports) {}

    public function __invoke(Request $request, WorkspaceContext $ctx): View
    {
        $user = $request->user();
        $owner = $user->can(Permissions::SETTINGS);
        $ws = $ctx->current();
        $data = ['owner' => $owner, 'ws' => $ws, 'spaces' => $ctx->allowed(), 'team' => null, 'steps' => [], 'todo' => [], 'path' => array_slice(Guide::path($user), 0, 4), 'login' => $user->last_login_at];

        $data['leads'] = $ws && $user->can(Permissions::LEADS) ? $this->leads($user) : null;
        if ($ws && $user->can(Permissions::TEAM)) {
            $data['team'] = $this->team($ctx);
        }
        $data['sale'] = $data['leads'] ? $this->sale($user) : null;
        $data['mine'] = $ws ? $this->mine($user) : null;
        // เจ้าของและคนที่มีสิทธิ์เห็นทั้งพื้นที่ คนอื่นเห็นเฉพาะของตัวเอง
        $all = $user->can(Permissions::AUDIT);
        $logs = fn () => AuditLog::query()->when($all, fn ($q) => $q->where(fn ($x) => $x->where('workspace_id', $ctx->id())->when($owner, fn ($y) => $y->orWhereNull('workspace_id'))), fn ($q) => $q->where('user_id', $user->id));
        $data += ['all' => $all, 'recent' => $logs()->latest('id')->limit(6)->get()];

        if ($owner) {
            $last = DbBackup::list()[0]['time'] ?? null;
            $data['steps'] = [
                ['label' => 'ใส่ชื่อองค์กรและโลโก้', 'sub' => 'ขึ้นบนเมนู หน้าเข้าสู่ระบบ และอีเมลที่ส่งออก', 'done' => setting('org.logo') !== null, 'go' => route('settings.org')],
                ['label' => 'ตั้งอีเมลของระบบ', 'sub' => 'ใช้ส่งคำเชิญและลิงก์ลืมรหัสผ่าน', 'done' => Postman::on(), 'go' => route('settings.mail')],
                ['label' => 'เชิญทีมงาน', 'sub' => 'ผู้จัดการ เซลส์ และทีมสนับสนุน', 'done' => User::count() > 1, 'go' => route('settings.team.index', ['open' => 'inviteForm'])],
                ['label' => 'เพิ่มสินค้าที่จะขาย', 'sub' => 'ใส่บริษัทเจ้าของก่อน แล้วเพิ่มสินค้า', 'done' => Product::here()->exists(), 'go' => route('catalog.vendors')],
                ['label' => 'เพิ่มลีดแรก', 'sub' => 'พิมพ์เอง หรือนำเข้าจาก Excel', 'done' => Lead::here()->exists(), 'go' => route('leads.create')],
                ['label' => 'สำรองข้อมูลครั้งแรก', 'sub' => 'ลองกดและดาวน์โหลดเก็บไว้นอกโฮสต์', 'done' => $last !== null, 'go' => route('settings.backup')],
            ];
            if (DemoData::exists() && User::where('email', 'not like', '%@example.com')->exists()) {
                $data['steps'][] = ['label' => 'ลบข้อมูลตัวอย่าง', 'sub' => 'ลองใช้จนพอใจแล้วค่อยลบ ข้อมูลที่เพิ่มเองไม่หาย', 'done' => false, 'go' => route('settings.backup').'#demo'];
            }
            if ($last && $last < now()->subDays(14)->timestamp) {
                $data['todo'][] = ['title' => 'ไม่ได้สำรองข้อมูลเกิน 14 วัน', 'sub' => 'ครั้งล่าสุด '.Ui::date(date('Y-m-d', $last)), 'icon' => 'database-exclamation', 'tint' => 'danger', 'url' => route('settings.backup'), 'go' => 'สำรองเลย'];
            }
        }
        if ($data['leads'] && $data['leads']['free'] && $user->can(Permissions::MANAGE)) {
            $data['todo'][] = ['title' => 'ลีดไม่มีผู้ดูแล '.$data['leads']['free'].' ราย', 'sub' => 'มอบหมายให้เซลส์ก่อนลูกค้าหลุด', 'icon' => 'person-slash', 'tint' => 'danger', 'url' => route('leads.index', ['k' => 'free']), 'go' => 'มอบหมาย'];
        }
        foreach ($data['mine']['late'] ?? [] as $a) {
            $data['todo'][] = ['title' => $a->title, 'sub' => ($a->lead ? $a->lead->company.' ' : '').'เลยมา '.max(1, (int) $a->starts_at->copy()->startOfDay()->diffInDays(today())).' วัน', 'icon' => Activity::TYPES[$a->type][1], 'tint' => 'danger', 'url' => route('tasks.show', $a), 'go' => 'เปิดงาน'];
        }
        if (($n = ($data['mine']['n_late'] ?? 0) - count($data['mine']['late'] ?? [])) > 0) {
            $data['todo'][] = ['title' => 'งานเลยกำหนดอีก '.$n.' งาน', 'sub' => 'ทำให้เสร็จ หรือเลื่อนพร้อมเหตุผล', 'icon' => 'calendar-x', 'tint' => 'danger', 'url' => route('tasks.index'), 'go' => 'ดู'];
        }
        if ($data['sale']) {
            $own = $data['leads']['q'];
            foreach ([['idle', 'ดีลไม่มีงานถัดไป', 'วางแผนให้รู้ว่าต้องทำอะไรต่อ', 'signpost-split', 'warning', 'วางแผน'], ['quiet', 'ลูกค้าเงียบ', 'ไม่ได้คุยกันตั้งแต่ '.Deal::quietDays().' วัน', 'chat-dots', 'warning', 'ดูดีล']] as [$k, $t, $x, $i, $c, $g]) {
                if ($data['sale'][$k]) {
                    $data['todo'][] = ['title' => $t.' '.$data['sale'][$k].' ดีล', 'sub' => $x, 'icon' => $i, 'tint' => $c, 'url' => route('deals.index', ['k' => $k] + $own), 'go' => $g];
                }
            }
            if ($n = $data['sale']['web']) {
                array_unshift($data['todo'], ['title' => 'คำขอจากหน้าเว็บ '.$n.' ราย', 'sub' => 'ลูกค้ารอให้ติดต่อกลับ', 'icon' => 'globe2', 'tint' => 'success', 'url' => route('web.index', ['k' => 'wait']), 'go' => 'ติดต่อ']);
            }
            if ($x = $data['sale']['drafts']) {
                $data['todo'][] = ['title' => 'แหล่งข้อมูลรออนุมัติ '.$x['n'].' แหล่ง', 'sub' => 'อนุมัติแล้วจึงใช้เป็นหลักฐานได้', 'icon' => 'patch-check', 'tint' => 'info', 'url' => route('leads.show', $x['lead']).'#evidence', 'go' => 'ตรวจ'];
            }
        }
        if ($data['leads'] && $data['leads']['inform']) {
            $data['todo'][] = ['title' => 'ต้องแจ้งเจ้าของข้อมูล '.$data['leads']['inform'].' คน', 'sub' => 'เหลือไม่ถึง 7 วันก่อนครบ 30 วัน', 'icon' => 'envelope-paper', 'tint' => 'danger', 'url' => route('leads.index', $data['leads']['q'] + ['k' => 'inform']), 'go' => 'ดู'];
        }
        if ($data['leads'] && $data['leads']['mine_todo']) {
            $data['todo'][] = ['title' => 'ลีดของฉันยังไม่พร้อมโทร '.$data['leads']['mine_todo'].' ราย', 'sub' => 'เติมข้อมูลที่ขาดแล้วโทรได้เลย', 'icon' => 'pencil-square', 'tint' => 'warning', 'url' => route('leads.prep'), 'go' => 'เตรียม'];
        }
        if ($data['team']) {
            foreach (['late' => ['คำเชิญหมดอายุแล้ว', 'ออกลิงก์ใหม่ หรือยกเลิกถ้าไม่ใช้แล้ว', 'calendar-x', 'danger'], 'soon' => ['คำเชิญใกล้หมดอายุ', 'เหลือไม่ถึง 2 วัน ลองทักไปถาม', 'hourglass-split', 'warning']] as $k => [$t, $s, $i, $c]) {
                if ($n = $data['team'][$k]) {
                    $data['todo'][] = ['title' => $t.' '.$n.' รายการ', 'sub' => $s, 'icon' => $i, 'tint' => $c, 'url' => route('settings.team.index'), 'go' => 'ดู'];
                }
            }
        }

        return view('home', $data);
    }

    /** ตัวเลขงานขายทุกตัวมาจาก ReportService ชุดเดียวกับหน้ารายงาน */
    private function sale(User $u): array
    {
        $r = $this->reports;
        $who = $u->can(Permissions::MANAGE) ? null : $u->id;
        $d = fn ($x) => $x->toDateString();
        $t = today();
        $month = $t->copy()->startOfMonth();
        $week = $t->copy()->startOfWeek();
        $calls = $r->calls($d($t->copy()->subDays(13)), $d($t), $who)->toBase()->selectRaw("date(called_at) d, count(*) n, sum(case when result <> 'noanswer' then 1 else 0 end) ok")->groupByRaw('date(called_at)')->get()->keyBy('d');
        $days = collect(range(13, 0))->map(fn ($i) => $t->copy()->subDays($i));
        $wk = $r->calls($d($week), $d($t), $who);
        $draft = Source::here()->where('status', 'draft')->whereHas('lead', fn ($l) => $l->whereNull('leads.deleted_at')->when($who !== null, fn ($q) => $q->where('owner_id', $who)));
        $n = (clone $draft)->count();

        return [
            'web' => WebInquiry::here()->seenBy($u)->waiting()->count(), 'who' => $who, 'selling' => $r->total($r->deals($who)->selling()), 'won' => $r->total($r->won($d($month), $d($t), $who)), 'month' => $d($month), 'week' => $d($week), 'today' => $d($t),
            'due' => $r->dueIn($d($month), $d($t->copy()->endOfMonth()), $who), 'calls' => (clone $wk)->count(), 'talked' => (clone $wk)->where('result', '<>', 'noanswer')->count(),
            'quiet' => $r->deals($who)->quiet()->count(), 'idle' => $r->deals($who)->idle()->count(), 'blockers' => $r->blockers($who), 'stages' => $r->stageItems($r->stages($who)), 'drafts' => $n ? ['n' => $n, 'lead' => (clone $draft)->oldest('id')->value('lead_id')] : null,
            'flow' => ['labels' => $days->map(fn ($x) => implode(' ', array_slice(explode(' ', Ui::date($x)), 0, 2)))->all(), 'calls' => $days->map(fn ($x) => (int) ($calls[$d($x)]->n ?? 0))->all(), 'talked' => $days->map(fn ($x) => (int) ($calls[$d($x)]->ok ?? 0))->all()],
        ];
    }

    /** งานของฉันเสมอ ไม่ใช่ของทีม ตรงกับหน้าปฏิทิน */
    private function mine(User $u): array
    {
        $q = fn () => Activity::here()->alive()->open()->where('assignee_id', $u->id)->with('lead', 'deal');

        return [
            'late' => $q()->where('starts_at', '<', today())->orderBy('starts_at')->limit(3)->get(), 'n_late' => $q()->where('starts_at', '<', today())->count(), 'n_today' => $q()->whereDate('starts_at', today())->count(),
            'done' => Activity::here()->alive()->where('status', 'done')->where('done_by', $u->id)->whereDate('actual_at', today())->count(),
            'next' => $q()->where('starts_at', '>=', today())->orderBy('starts_at')->orderBy('id')->limit(5)->get(), 'clock' => $q()->where('has_time', true)->where('starts_at', '>=', now())->orderBy('starts_at')->first(),
        ];
    }

    /** ผู้จัดการเห็นตัวเลขทั้งทีม เซลส์เห็นของตัวเอง รายการพร้อมโทรเป็นของตัวเองเสมอ */
    private function leads(User $u): array
    {
        $all = $u->can(Permissions::MANAGE);
        $live = "dnc_at is null and status in ('new','talking')";
        $n = Lead::here()->toBase()->selectRaw("count(*) total, sum(case when owner_id = ? then 1 else 0 end) mine, sum(case when owner_id is null and dnc_at is null and status <> 'closed' then 1 else 0 end) free, sum(case when owner_id = ? and ready <> 31 and $live then 1 else 0 end) mine_todo", [$u->id, $u->id])->first();
        $s = Lead::here()->when(! $all, fn ($q) => $q->where('owner_id', $u->id))->toBase()->selectRaw("sum(case when ready = 31 and $live then 1 else 0 end) ok, sum(case when ready <> 31 and $live then 1 else 0 end) todo")->first();

        $late = Contact::here()->uninformed()->whereDate('got_on', '<=', today()->subDays(Privacy::DAYS - 7))->when(! $all, fn ($q) => $q->whereRelation('lead', 'owner_id', $u->id))->count();

        return ['all' => $all, 'inform' => $late, 'total' => (int) ($all ? $n->total : $n->mine), 'free' => (int) $n->free, 'mine_todo' => (int) $n->mine_todo, 'ok' => (int) $s->ok, 'todo' => (int) $s->todo,
            'q' => $all ? [] : ['owner' => $u->id],
            'calls' => Lead::here()->with('industry', 'contacts', 'owner')->when(! $all, fn ($q) => $q->where('owner_id', $u->id))->where('ready', Lead::READY)->open()->where(fn ($q) => $q->whereNull('follow_on')->orWhereDate('follow_on', '<=', today()))->orderByRaw('case when follow_on is null then 1 else 0 end')->orderBy('follow_on')->orderByRaw('case when touched_at is null then 0 else 1 end')->orderBy('id')->limit(5)->get()];
    }

    /** ตัวเลขของพื้นที่ทำงานที่เปิดอยู่ */
    private function team(WorkspaceContext $ctx): array
    {
        $ws = $ctx->current();
        $n = DB::table('workspace_user')->join('users', 'users.id', '=', 'workspace_user.user_id')->where('workspace_id', $ws->id)->where('is_active', true)->selectRaw('role_id, count(*) n')->groupBy('role_id')->pluck('n', 'role_id');
        $open = $ws->invitations()->open()->with('role')->orderBy('expires_at')->get();

        return [
            'members' => (int) $n->sum(), 'week' => $ws->users()->where('is_active', true)->where('last_login_at', '>=', now()->subDays(7))->count(),
            'invites' => $open, 'late' => $open->filter(fn ($i) => $i->expires_at->isPast())->count(), 'soon' => $open->filter(fn ($i) => $i->expires_at->isFuture() && $i->expires_at->lt(now()->addDays(2)))->count(),
            'roles' => $ctx->memberRoles()->map(fn ($r) => ['label' => $r->label, 'value' => (int) ($n[$r->id] ?? 0), 'color' => self::COLORS[$r->key]])->filter(fn ($r) => $r['value'] > 0)->values()->all(),
        ];
    }
}
