<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * พื้นที่ทำงานที่ผู้ใช้คนนี้เข้าได้ และพื้นที่ที่กำลังเปิดอยู่ เปิดทีละพื้นที่เสมอ ข้อมูลสองทีมจึงไม่ปนกันบนหน้าเดียว
 * ทุกหน้าที่มีข้อมูลงานขายต้องกรองด้วย id() เจ้าของระบบเข้าได้ทุกพื้นที่ คนอื่นเฉพาะที่ผูกไว้ พื้นที่ที่ปิดแล้วไม่อยู่ในรายการ
 */
class WorkspaceContext
{
    private array $allowed = [];

    private array $pivot = [];

    private ?Collection $roles = null;

    /** @return Collection<int, Workspace> */
    public function allowed(?User $user = null): Collection
    {
        $user ??= auth()->user();
        if (! $user) {
            return collect();
        }

        return $this->allowed[$user->id] ??= ($user->isOwner() ? Workspace::query() : $user->workspaces())
            ->where('is_active', true)->orderBy('code')->get()->keyBy('id');
    }

    public function current(): ?Workspace
    {
        $all = $this->allowed();

        return $all->get((int) session('workspace_id')) ?? $all->get((int) auth()->user()?->last_workspace_id) ?? $all->first();
    }

    /** ใช้กับ where('workspace_id', ...) ไม่มีพื้นที่ได้ 0 ซึ่งไม่ตรงกับแถวไหนเลย */
    public function id(): int
    {
        return (int) $this->current()?->id;
    }

    public function select(int $id): bool
    {
        if (! $this->allowed()->has($id)) {
            return false;
        }
        session(['workspace_id' => $id]);
        auth()->user()->forceFill(['last_workspace_id' => $id])->saveQuietly();

        return true;
    }

    public function role(string $key): ?Role
    {
        return $this->roles()->firstWhere('key', $key);
    }

    public function roleOf(User $user, int $workspace): ?Role
    {
        $map = $this->pivot[$user->id] ??= DB::table('workspace_user')->where('user_id', $user->id)->pluck('role_id', 'workspace_id')->all();

        return isset($map[$workspace]) ? $this->roles()->get($map[$workspace]) : null;
    }

    /** บทบาทที่ให้สมาชิกได้ ไม่รวมเจ้าของระบบ @return Collection<int, Role> */
    public function memberRoles(): Collection
    {
        return $this->roles()->where('key', '!=', 'owner');
    }

    /** เรียกหลังเปลี่ยนสมาชิกหรือสิทธิ์ในคำขอเดียวกัน */
    public function forget(): void
    {
        $this->allowed = $this->pivot = [];
        $this->roles = null;
    }

    private function roles(): Collection
    {
        return $this->roles ??= Role::orderBy('sort')->get()->keyBy('id');
    }
}
