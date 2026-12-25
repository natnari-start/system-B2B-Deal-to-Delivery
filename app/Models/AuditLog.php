<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** กลุ่มของรายการ ใช้เป็นตัวกรองและไอคอน */
    public const GROUPS = [
        'auth' => ['การเข้าใช้งาน', 'box-arrow-in-right'],
        'lead' => ['ลีดและผู้ติดต่อ', 'building'],
        'ai' => ['AI', 'stars'],
        'playbook' => ['คู่มือขาย', 'journal-bookmark'],
        'deal' => ['ดีล', 'briefcase'],
        'task' => ['ปฏิทิน', 'calendar3'],
        'call' => ['การโทร', 'telephone'],
        'email' => ['อีเมลถึงลูกค้า', 'envelope'],
        'dnc' => ['ห้ามติดต่อ', 'slash-circle'],
        'fact' => ['หลักฐาน', 'patch-check'],
        'source' => ['แหล่งข้อมูล', 'link-45deg'],
        'report' => ['รายงาน', 'bar-chart'],
        'catalog' => ['แคตตาล็อก', 'box-seam'],
        'team' => ['สมาชิกและคำเชิญ', 'people'],
        'user' => ['บัญชีผู้ใช้', 'person-gear'],
        'role' => ['บทบาทและสิทธิ์', 'shield-lock'],
        'workspace' => ['พื้นที่ทำงาน', 'layers'],
        'system' => ['ระบบ', 'hdd-stack'],
        'setting' => ['ตั้งค่า', 'gear'],
    ];

    protected $fillable = ['user_id', 'user_name', 'workspace_id', 'subject', 'action', 'description', 'changes', 'ip'];

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function group(): array
    {
        return self::GROUPS[strtok($this->action, '.')] ?? ['อื่น ๆ', 'dot'];
    }
}
