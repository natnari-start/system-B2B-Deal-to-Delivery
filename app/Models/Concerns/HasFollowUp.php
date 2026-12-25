<?php

namespace App\Models\Concerns;

use App\Models\Contact;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** สายโทรและอีเมล: ผูกกับลีด มีวันติดตาม และยกเลิกได้แต่ลบไม่ได้ */
trait HasFollowUp
{
    /** วันที่ทีมวางแผนเอง กับวันที่ลูกค้าตกลงแล้ว มีความหมายต่างกัน */
    public static function followKinds(): array
    {
        return ['team' => 'ทีมวางแผนเอง', 'agreed' => 'ลูกค้าตกลงแล้ว'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function scopeValid(Builder $q): void
    {
        $q->whereNull($this->qualifyColumn('voided_at'));
    }
}
