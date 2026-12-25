<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** รับเงิน 1 ครั้ง ลบไม่ได้ ยกเลิกได้พร้อมเหตุผล */
class DealReceipt extends Model
{
    public const METHODS = ['transfer' => 'โอนเงิน', 'cheque' => 'เช็ค', 'cash' => 'เงินสด', 'card' => 'บัตร', 'other' => 'อื่น ๆ'];

    protected $fillable = ['deal_payment_id', 'request_id', 'amount', 'paid_on', 'method', 'ref', 'created_by', 'voided_at', 'voided_by', 'void_note'];

    protected $casts = ['amount' => 'integer', 'paid_on' => 'date', 'voided_at' => 'datetime'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
