<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * ปฏิทินส่วนตัวแบบ iCalendar ให้มือถือและ Google ดึงไปเอง อ่านได้อย่างเดียว
 * ใครมีลิงก์ก็เปิดได้ จึงมีแค่ชื่องานกับชื่อบริษัท ไม่มีชื่อ เบอร์ อีเมลลูกค้า โน้ต หรือยอดเงินออกไป
 */
class CalendarFeed
{
    private const MINUTES = ['meet' => 60, 'demo' => 60, 'deliver' => 120];

    public static function url(User $u): ?string
    {
        // กุญแจของระบบเปลี่ยนแล้วถอดไม่ได้ ถือว่ายังไม่มีลิงก์
        $k = $u->ics_hash ? rescue(fn () => $u->ics_key, null, false) : null;

        return $k ? route('calendar.feed', $k) : null;
    }

    public function make(User $u): void
    {
        $k = Str::random(48);
        $u->forceFill(['ics_key' => $k, 'ics_hash' => hash('sha256', $k)])->save();
    }

    public function drop(User $u): void
    {
        $u->forceFill(['ics_key' => null, 'ics_hash' => null])->save();
    }

    public static function owner(string $key): ?User
    {
        return User::where('ics_hash', hash('sha256', $key))->where('is_active', true)->first();
    }

    public function text(User $u): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'dealone';
        $out = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//DealOne//TH', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:'.$this->esc(setting('org.name', config('dealone.name')).' งานของ '.$u->name), 'X-WR-TIMEZONE:Asia/Bangkok', 'REFRESH-INTERVAL;VALUE=DURATION:PT1H', 'X-PUBLISHED-TTL:PT1H'];
        $rows = Activity::where('assignee_id', $u->id)->whereIn('workspace_id', app(WorkspaceContext::class)->allowed($u)->modelKeys())->alive()->where('status', '<>', 'cancelled')
            ->where('starts_at', '>=', today()->subDays(30))->where('starts_at', '<', today()->addYear())->with('lead')->orderBy('starts_at')->orderBy('id')->limit(1000)->get();
        $utc = fn ($d) => $d->copy()->utc()->format('Ymd\THis\Z');
        foreach ($rows as $a) {
            $title = ($a->status === 'done' ? '✓ ' : '').$a->title.($a->lead ? ' '.$a->lead->company : '');
            array_push($out, 'BEGIN:VEVENT', 'UID:task-'.$a->id.'@'.$host, 'DTSTAMP:'.$utc($a->updated_at), 'LAST-MODIFIED:'.$utc($a->updated_at), 'SEQUENCE:'.max(0, $a->updated_at->timestamp - $a->created_at->timestamp));
            if ($a->has_time) {
                array_push($out, 'DTSTART:'.$utc($a->starts_at), 'DTEND:'.$utc($a->starts_at->copy()->addMinutes(self::MINUTES[$a->type] ?? 30)));
            } else {
                array_push($out, 'DTSTART;VALUE=DATE:'.$a->starts_at->format('Ymd'), 'DTEND;VALUE=DATE:'.$a->starts_at->copy()->addDay()->format('Ymd'), 'TRANSP:TRANSPARENT');
            }
            array_push($out, 'SUMMARY:'.$this->esc($title), 'DESCRIPTION:'.$this->esc(Activity::TYPES[$a->type][0].($a->kind === 'agreed' ? ' ลูกค้าตกลงแล้ว' : '')."\n".route('tasks.go', $a)), 'URL:'.route('tasks.go', $a));
            if ($a->has_time && $a->isOpen()) {
                array_push($out, 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:'.$this->esc($title), 'TRIGGER:-PT30M', 'END:VALARM');
            }
            $out[] = 'END:VEVENT';
        }
        $out[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($this->fold(...), $out))."\r\n";
    }

    private function esc(string $s): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $s);
    }

    /** มาตรฐานให้ยาวบรรทัดละไม่เกิน 75 ไบต์ ตัดโดยไม่ผ่ากลางตัวอักษรไทย */
    private function fold(string $s): string
    {
        $out = '';
        for ($max = 75; strlen($s) > $max; $max = 74) {
            $x = mb_strcut($s, 0, $max, 'UTF-8');
            $out .= $x."\r\n ";
            $s = substr($s, strlen($x));
        }

        return $out.$s;
    }
}
