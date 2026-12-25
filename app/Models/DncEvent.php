<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** ตั้งห้ามติดต่อ 1 ครั้ง ยกเลิกแล้วแถวยังอยู่เป็นประวัติ */
class DncEvent extends Model
{
    use InWorkspace;

    public const REASONS = ['ask' => 'เจ้าตัวขอไม่ให้ติดต่อ', 'object' => 'คัดค้านการใช้ข้อมูลส่วนบุคคล', 'wrong' => 'ติดต่อผิดคน', 'other' => 'อื่น ๆ'];

    protected $fillable = ['workspace_id', 'lead_id', 'contact_id', 'scope', 'label', 'reason', 'note', 'created_by', 'created_name', 'lifted_by', 'lifted_name', 'lifted_at', 'lift_reason', 'lift_proof'];

    protected $casts = ['lifted_at' => 'datetime'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    /** @return array<string, int> ชนิด => จำนวนที่ถูกปิด */
    public function counts(): array
    {
        return DB::table('dnc_keys')->where('dnc_event_id', $this->id)->where('kind', '<>', 'name')->selectRaw('kind, count(*) n')->groupBy('kind')->pluck('n', 'kind')->all();
    }
}
