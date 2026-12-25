<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Invitation;
use App\Models\Lead;
use App\Models\User;
use App\Services\Audit;
use App\Services\Email\Letters;
use App\Services\Email\Postman;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** สมาชิกและคำเชิญของพื้นที่ทำงานที่เปิดอยู่ คำสั่งทุกตัวหาแถวผ่านพื้นที่นี้ รหัสของพื้นที่อื่นได้ 404 */
class TeamController extends Controller
{
    public function __construct(private Audit $audit, private WorkspaceContext $ctx) {}

    public function index(): View
    {
        $q = Ui::q('q');
        $ws = $this->ctx->current() ?? abort(404);
        $roles = $this->ctx->memberRoles();
        $rows = Ui::sort($ws->users(), ['name' => 'users.name', 'login' => 'last_login_at'], 'users.name', 'asc')
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', Ui::like($q))->orWhere('email', 'like', Ui::like($q))->orWhere('phone', 'like', Ui::like($q))))
            ->when(ctype_digit(Ui::q('role')), fn ($x) => $x->wherePivot('role_id', (int) Ui::q('role')))
            ->paginate(Ui::perPage());
        $invites = $ws->invitations()->open()->with('role', 'inviter')->latest('id')->get();
        $count = DB::table('workspace_user')->where('workspace_id', $ws->id)->selectRaw('role_id, count(*) n')->groupBy('role_id')->pluck('n', 'role_id');

        return view('settings.team', ['ws' => $ws, 'rows' => $rows, 'roles' => $roles->pluck('label', 'id')->all(), 'invites' => $invites, 'count' => $count, 'mailOn' => Postman::on()]);
    }

    public function panel(int $member): View
    {
        $u = $this->member($member);
        $role = $u->roleIn($this->ctx->id());

        return view('settings.team-panel', ['u' => $u, 'role' => $role, 'me' => $u->is(auth()->user()), 'can' => array_filter(Permissions::ALL, fn ($k) => $role->allows($k), ARRAY_FILTER_USE_KEY)]);
    }

    public function role(Request $request, int $member)
    {
        $u = $this->member($member);
        if ($u->is($request->user())) {
            return Ui::fail('เปลี่ยนบทบาทของตัวเองไม่ได้ ให้เจ้าของระบบเปลี่ยนให้');
        }
        $data = $request->validate(['role_id' => ['required', Rule::in($this->ctx->memberRoles()->keys())]]);
        $old = $u->roleIn($this->ctx->id())->label;
        $u->workspaces()->updateExistingPivot($this->ctx->id(), ['role_id' => $data['role_id']]);
        $new = $this->ctx->memberRoles()->get((int) $data['role_id'])->label;
        if ($old !== $new) {
            $this->audit->log('team.role', 'เปลี่ยนบทบาทของ '.$u->name, ['role_id' => ['old' => $old, 'new' => $new]], $this->ctx->id());
        }

        return Ui::done($u->name.' เป็น'.$new.'แล้ว');
    }

    public function remove(Request $request, int $member)
    {
        $u = $this->member($member);
        if ($u->is($request->user())) {
            return Ui::fail('เอาตัวเองออกไม่ได้ ให้เจ้าของระบบทำให้');
        }
        $n = DB::transaction(function () use ($u) {
            $u->workspaces()->detach($this->ctx->id());

            Activity::open()->where('workspace_id', $this->ctx->id())->where('assignee_id', $u->id)->update(['assignee_id' => null]);

            return Lead::where('workspace_id', $this->ctx->id())->where('owner_id', $u->id)->update(['owner_id' => null]);
        });
        $this->audit->log('team.remove', 'เอา '.$u->name.' ออกจาก '.$this->ctx->current()->name.($n ? ' มีลีดไม่มีผู้ดูแล '.$n.' ราย' : ''), [], $this->ctx->id());

        return Ui::done('เอา '.$u->name.' ออกจากพื้นที่นี้แล้ว '.($n ? 'ลีด '.$n.' รายรอผู้ดูแลใหม่' : 'บัญชียังอยู่'), to: route('settings.team.index'));
    }

    public function invite(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:120'], 'role_id' => ['required', Rule::in($this->ctx->memberRoles()->keys())]]);
        $ws = $this->ctx->current() ?? abort(404);
        $u = User::where('email', $data['email'])->first();
        if ($u && ($u->isOwner() || $ws->users()->whereKey($u->id)->exists())) {
            throw ValidationException::withMessages(['email' => $u->isOwner() ? 'คนนี้เป็นเจ้าของระบบ เข้าได้ทุกพื้นที่อยู่แล้ว' : 'คนนี้อยู่ในพื้นที่นี้แล้ว']);
        }
        if ($ws->invitations()->open()->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => 'เชิญอีเมลนี้ไว้แล้ว กดออกลิงก์ใหม่ที่รายการคำเชิญ']);
        }
        $i = new Invitation($data + ['workspace_id' => $ws->id, 'invited_by' => $request->user()->id]);
        $this->audit->log('team.invite', 'เชิญ '.$i->email.' เป็น'.$this->ctx->memberRoles()->get((int) $data['role_id'])->label, [], $ws->id);

        return $this->give($i);
    }

    /** ลิงก์เดิมใช้ไม่ได้ทันที */
    public function renew(int $invite)
    {
        $i = $this->pending($invite);
        $this->audit->log('team.invite', 'ออกลิงก์เชิญใหม่ให้ '.$i->email, [], $this->ctx->id());

        return $this->give($i);
    }

    public function cancel(int $invite)
    {
        $i = $this->pending($invite);
        $i->update(['cancelled_at' => now()]);
        $this->audit->log('team.cancel', 'ยกเลิกคำเชิญของ '.$i->email, [], $this->ctx->id());

        return Ui::done('ยกเลิกคำเชิญแล้ว ลิงก์ที่ส่งไปใช้ไม่ได้');
    }

    private function give(Invitation $i)
    {
        $link = $i->issue();
        $error = Postman::on() ? Letters::invite($i->load('workspace', 'role', 'inviter'), $link) : null;
        session()->flash('link', ['title' => 'ลิงก์เชิญของ '.$i->email, 'url' => $link, 'sent' => Postman::on() && ! $error, 'error' => $error, 'note' => 'ใช้ได้ '.Invitation::DAYS.' วัน ใช้ได้ครั้งเดียว']);

        return Ui::done(Postman::on() && ! $error ? 'ส่งคำเชิญทางอีเมลแล้ว' : 'สร้างลิงก์เชิญแล้ว คัดลอกไปส่งเอง', to: route('settings.team.index'));
    }

    private function member(int $id): User
    {
        return $this->ctx->current()?->users()->findOrFail($id) ?? abort(404);
    }

    private function pending(int $id): Invitation
    {
        return Invitation::where('workspace_id', $this->ctx->id())->open()->findOrFail($id);
    }
}
