<?php

namespace App\Models;

use App\Models\Concerns\HasFollowUp;
use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Call extends Model
{
    use HasFollowUp, InWorkspace;

    /** ผล => [ชื่อ, สี, ไอคอน] */
    public const RESULTS = [
        'talked' => ['ได้คุย', 'success', 'chat-dots'],
        'callback' => ['ให้โทรกลับ', 'info', 'arrow-repeat'],
        'noanswer' => ['ไม่รับสาย', 'warning', 'telephone-x'],
        'refused' => ['ไม่สนใจ', 'muted', 'x-circle'],
        'stop' => ['ขอไม่ให้ติดต่อ', 'danger', 'slash-circle'],
    ];

    /** ความสนใจ => [ชื่อ, สี] คุยแล้วแต่ไม่ได้ถาม ต้องบันทึกตามจริง ห้ามเดา */
    public const INTEREST = ['high' => ['สนใจมาก', 'success'], 'some' => ['สนใจ', 'info'], 'low' => ['สนใจน้อย', 'warning'], 'none' => ['ไม่สนใจ', 'muted'], 'unasked' => ['ไม่ได้สอบถาม', 'muted']];

    protected $fillable = ['workspace_id', 'lead_id', 'contact_id', 'contact_name', 'user_id', 'request_id', 'called_at', 'result', 'note', 'promise', 'next_step', 'follow_on', 'follow_kind', 'voided_at', 'voided_by', 'void_note'];

    protected $attributes = ['note' => null, 'promise' => null, 'next_step' => null, 'follow_on' => null, 'follow_kind' => null, 'voided_at' => null, 'contact_name' => null];

    protected $casts = ['called_at' => 'datetime', 'follow_on' => 'date', 'voided_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'call_product')->withPivot('interest')->withTrashed();
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class);
    }

    /** ได้คุยกับคนจริง ไม่ใช่แค่กดโทร */
    public function reached(): bool
    {
        return $this->result !== 'noanswer';
    }
}
