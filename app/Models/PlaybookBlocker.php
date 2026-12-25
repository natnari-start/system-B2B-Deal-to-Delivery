<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** แนวทางของจุดติด 1 แบบ */
class PlaybookBlocker extends Model
{
    public const FIELDS = ['approach', 'questions', 'next_step', 'next_type', 'days'];

    protected $fillable = ['playbook_version_id', 'item', 'approach', 'questions', 'next_step', 'next_type', 'days', 'rev'];

    protected $attributes = ['questions' => null, 'rev' => 1];

    protected $casts = ['days' => 'integer', 'rev' => 'integer'];

    /** @return array<int, string> */
    public function questionList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $this->questions))));
    }

    /** วันทบทวนที่แนะนำ ตรงเสาร์อาทิตย์เลื่อนไปวันจันทร์ */
    public function reviewOn(): string
    {
        $d = today()->addDays($this->days);

        return ($d->isWeekend() ? $d->next('Monday') : $d)->toDateString();
    }
}
