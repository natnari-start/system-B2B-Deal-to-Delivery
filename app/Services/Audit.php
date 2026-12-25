<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\Installer;
use App\Models\Contact;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\ProductCategory;
use App\Models\Vendor;
use App\Support\Ui\Status;
use Illuminate\Database\Eloquent\Model;

/** บันทึกว่าใครทำอะไร เมื่อไร เปลี่ยนจากอะไรเป็นอะไร */
class Audit
{
    private const HIDE = ['password', 'remember_token', 'updated_at', 'created_at', 'last_login_at', 'company_key', 'phone_key', 'domain', 'ready'];

    public function log(string $action, string $description, array $changes = [], ?int $workspaceId = null, ?string $subject = null): AuditLog
    {
        $u = auth()->user();

        $row = [
            'user_id' => $u?->getKey(), 'user_name' => $u?->name, 'workspace_id' => $workspaceId, 'subject' => $subject,
            'action' => $action, 'description' => mb_substr($description, 0, 500),
            'changes' => $changes ?: null, 'ip' => request()->ip(),
        ];
        // ไฟล์ใหม่แต่ฐานข้อมูลยังไม่อัปเดต คอลัมน์อาจยังไม่มี ต้องเข้าสู่ระบบไปกดอัปเดตได้
        if (Installer::isInstalled() && Installer::needsUpdate()) {
            unset($row['subject']);

            return rescue(fn () => AuditLog::create($row), new AuditLog($row), false);
        }

        return AuditLog::create($row);
    }

    /** เก็บชื่อ ไม่เก็บเลข อ่านย้อนหลังได้แม้ตัวเลือกนั้นถูกลบไปแล้ว */
    private function say(string $k, mixed $v): mixed
    {
        if ($v === null) {
            return null;
        }

        return match ($k) {
            'industry_id' => Industry::find($v)?->name ?? $v,
            'vendor_id' => Vendor::find($v)?->name ?? $v,
            'product_category_id' => ProductCategory::find($v)?->name ?? $v,
            'source' => Lead::SOURCES[$v] ?? $v,
            'role' => Contact::ROLES[$v] ?? $v,
            'status' => Status::opts('lead')[$v] ?? $v,
            default => $v,
        };
    }

    /** ค่าที่เปลี่ยนของ model ที่เพิ่ง save (ไม่รวมรหัสผ่าน) */
    public function diff(Model $m, array $before = []): array
    {
        $out = [];
        foreach (array_diff_key($m->getChanges(), array_flip(self::HIDE)) as $k => $new) {
            $out[$k] = ['old' => $this->say($k, $before[$k] ?? null), 'new' => $this->say($k, $new)];
        }

        return $out;
    }
}
