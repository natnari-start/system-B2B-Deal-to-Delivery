<?php

namespace App\Models;

use App\Support\Notify\Topics;
use Illuminate\Database\Eloquent\Model;

/** เรื่องที่แจ้งในกระดิ่งของผู้ใช้ 1 คน */
class Notice extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['read_at' => 'datetime'];

    public static function mine()
    {
        return self::where('user_id', auth()->id());
    }

    /** @return array{0: string, 1: string} ไอคอนและสี */
    public function look(): array
    {
        $t = Topics::ALL[$this->topic] ?? null;

        return [$t['icon'] ?? 'bell', $t['tint'] ?? 'primary'];
    }
}
