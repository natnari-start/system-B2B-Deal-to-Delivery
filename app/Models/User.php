<?php

namespace App\Models;

use App\Services\Email\Letters;
use App\Services\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** บทบาทผูกกับพื้นที่ทำงาน คนเดียวเป็นผู้จัดการในทีมหนึ่งและเป็นเซลส์ในอีกทีมได้ เจ้าของระบบเห็นทุกพื้นที่ */
class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['name', 'phone', 'email', 'password', 'is_owner', 'is_active', 'must_change_password', 'notify_off', 'last_workspace_id'];

    protected $attributes = ['is_owner' => false, 'is_active' => true, 'must_change_password' => false, 'phone' => null, 'notify_off' => null, 'last_workspace_id' => null, 'last_login_at' => null, 'ics_key' => null, 'ics_hash' => null];

    protected $hidden = ['password', 'remember_token', 'ics_key', 'ics_hash'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_owner' => 'boolean', 'is_active' => 'boolean', 'must_change_password' => 'boolean', 'notify_off' => 'array', 'last_login_at' => 'datetime', 'ics_key' => 'encrypted'];
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_user')->withPivot('role_id');
    }

    public function isOwner(): bool
    {
        return (bool) $this->is_owner;
    }

    /** บทบาทในพื้นที่ทำงาน ไม่ระบุ = พื้นที่ที่กำลังเปิดอยู่ ไม่ได้เป็นสมาชิกได้ null */
    public function roleIn(?int $workspace = null): ?Role
    {
        $ctx = app(WorkspaceContext::class);
        if ($this->isOwner()) {
            return $ctx->role('owner');
        }
        $workspace ??= $ctx->current()?->id;

        return $workspace ? $ctx->roleOf($this, $workspace) : null;
    }

    public function allowedTo(string $permission, ?int $workspace = null): bool
    {
        return $this->isOwner() || (bool) $this->roleIn($workspace)?->allows($permission);
    }

    public function roleLabel(?int $workspace = null): string
    {
        return $this->roleIn($workspace)?->label ?? 'ยังไม่มีพื้นที่ทำงาน';
    }

    public function sendPasswordResetNotification($token): void
    {
        Letters::reset($this, $token);
    }

    /** เหลือเจ้าของที่ใช้งานได้คนเดียวคือคนนี้ ห้ามปิดหรือถอดสิทธิ์ ไม่งั้นไม่มีใครเข้าหน้าตั้งค่าได้ */
    public function isLastOwner(): bool
    {
        return $this->isOwner() && $this->is_active && ! self::where('is_owner', true)->where('is_active', true)->whereKeyNot($this->id)->exists();
    }
}
