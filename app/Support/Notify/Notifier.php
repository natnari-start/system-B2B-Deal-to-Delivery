<?php

namespace App\Support\Notify;

use App\Models\Notice;
use App\Models\NotifyTarget;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Support\Ui\Ui;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** แจ้งเตือนทุกช่องทางผ่านที่นี่ เรื่องเดียวกันแจ้งครั้งเดียว ส่งไม่ได้ไม่กระทบงานที่บันทึก */
class Notifier
{
    private const RETRY = [1, 5, 30, 120]; // นาที

    /** เรื่องที่แจ้งทันที เรียกหลังบันทึกงาน $key ห้ามซ้ำของเรื่องนั้น */
    public static function now(string $topic, string $key, ?int $workspace, string $title, string $body, string $path, ?int $own = null): void
    {
        $actor = auth()->id();
        DB::afterCommit(fn () => rescue(function () use ($topic, $key, $workspace, $title, $body, $path, $own, $actor) {
            DB::transaction(function () use ($topic, $key, $workspace, $title, $body, $path, $own, $actor) {
                if (! self::mark($topic.':'.$key)) {
                    return;
                }
                $rule = Topics::rule($topic);
                $to = self::people($topic, $workspace, $own)->reject(fn ($u) => $u->id === $actor);
                if ($rule['bell']) {
                    self::bell($to, $topic, $title, $body, $path);
                }
                $text = $title."\n".$body."\n".url($path);
                foreach (self::targets($to, $topic, $workspace, $rule) as $t) {
                    self::queue($t, $topic, $text);
                }
            });
            self::soon();
        }));
    }

    /** งานทุกนาที เรียกจาก cron หรือจาก WebCron */
    public static function tick(): void
    {
        $h = (int) setting('notify.hour', '8');
        if (now()->hour >= $h) {
            self::morning();
        }
        self::flush();
    }

    /** รวมเรื่องที่ถึงกำหนดของวัน คนหนึ่งได้ข้อความเดียว */
    public static function morning(): void
    {
        $day = 'morning:'.today()->toDateString();
        if (DB::table('notify_marks')->where('mark', $day)->exists()) {
            return;
        }
        $lock = Cache::lock('notify.morning', 300);
        if (! $lock->get()) {
            return;
        }
        try {
            DB::transaction(function () use ($day) {
                if (! self::mark($day)) {
                    return;
                }
                $out = []; // ปลายทาง => [เรื่อง => ข้อความ]
                $who = [];
                foreach (Topics::ALL as $topic => $t) {
                    if ($t['kind'] !== 'day') {
                        continue;
                    }
                    $rule = Topics::rule($topic);
                    if (! $rule['bell'] && ! $rule['line'] && ! $rule['telegram']) {
                        continue;
                    }
                    $items = rescue(fn () => Scan::topic($topic, $rule['days']), []);
                    $items = array_values(array_filter($items, fn ($i) => self::mark($topic.':'.$i['key'])));
                    if (! $items) {
                        continue;
                    }
                    $mine = []; // คน => รายการที่เห็นได้
                    foreach ($items as $i) {
                        foreach (self::people($topic, $i['workspace'], $i['own'] ?? null) as $u) {
                            $mine[$u->id]['u'] = $u;
                            $mine[$u->id]['i'][] = $i['text'];
                        }
                    }
                    foreach ($mine as $id => $m) {
                        [$title, $body] = self::say($topic, $m['i']);
                        if ($rule['bell']) {
                            self::bell(collect([$m['u']]), $topic, $title, str_replace("\n", ' · ', $body), route($t['url'][0], $t['url'][1], false));
                        }
                        foreach (self::targets(collect([$m['u']]), $topic, null, $rule, false) as $tg) {
                            $out[$tg->id][] = $title."\n".$body;
                            $who[$tg->id] = $tg;
                        }
                    }
                    foreach (self::groups($rule) as $tg) {
                        $see = array_filter($items, fn ($i) => $tg->workspace_id === null || $i['workspace'] === null || $i['workspace'] === $tg->workspace_id);
                        if ($see && empty($t['private'])) { // เรื่องของเจ้าของระบบไม่ส่งเข้ากลุ่ม
                            [$title, $body] = self::say($topic, array_column($see, 'text'));
                            $out[$tg->id][] = $title."\n".$body;
                            $who[$tg->id] = $tg;
                        }
                    }
                }
                foreach ($out as $id => $parts) {
                    self::queue($who[$id], 'morning', setting('org.name', config('dealone.name')).' '.Ui::date(today(), 'long')."\n\n".implode("\n\n", $parts)."\n\n".url('/'));
                }
            });
        } finally {
            $lock->release();
        }
    }

    /** ส่งข้อความที่รออยู่ ทำทีละโปรเซส */
    public static function flush(int $seconds = 25): int
    {
        if (! OutboxMessage::where('status', 'wait')->where('next_at', '<=', now())->exists()) {
            return 0;
        }
        $lock = Cache::lock('notify.flush', 180);
        if (! $lock->get()) {
            return 0;
        }
        $end = microtime(true) + $seconds;
        $n = 0;
        $line = false;
        try {
            foreach (OutboxMessage::where('status', 'wait')->where('next_at', '<=', now())->with('target.user')->orderBy('id')->limit(60)->get() as $m) {
                if (microtime(true) > $end) {
                    break;
                }
                $t = $m->target;
                if (! $t->is_active || ($t->user_id && ! $t->user?->is_active)) {
                    $m->update(['status' => 'failed', 'error' => 'ปลายทางนี้ปิดไปแล้ว']);

                    continue;
                }
                // นับก่อนส่ง โปรเซสหยุดกลางทางจะไม่วนส่งไม่รู้จบ
                $try = $m->tries + 1;
                $wait = self::RETRY[$try - 1] ?? null;
                $m->update(['tries' => $try, 'next_at' => now()->addMinutes($wait ?? 240)]);
                $r = $t->channel === 'line' ? Line::send($t->address, $m->body, $m->send_key) : Telegram::send($t->address, $m->body, $m->send_key);
                $line = $line || $t->channel === 'line';
                if ($r['ok']) {
                    $m->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
                    $t->last_error && $t->update(['last_error' => null]);
                    $n++;

                    continue;
                }
                $m->update(['status' => $r['retry'] && $wait ? 'wait' : 'failed', 'error' => mb_substr((string) $r['error'], 0, 200)]);
                $t->update(['last_error' => mb_substr((string) $r['error'], 0, 200)] + ($r['gone'] ? ['is_active' => false] : []));
            }
        } finally {
            $lock->release();
        }
        if ($line) {
            rescue(fn () => Line::quota(true), null, false);
        }

        return $n;
    }

    /** ลบของเก่า เรียกจากงานรายวัน */
    public static function sweep(): void
    {
        Notice::where('created_at', '<', now()->subDays(180))->delete();
        OutboxMessage::where('status', '<>', 'wait')->where('created_at', '<', now()->subDays(60))->delete();
        DB::table('notify_marks')->where('created_at', '<', now()->subDays(500))->delete();
    }

    /**
     * คนที่ต้องได้เรื่องนี้: มีสิทธิ์ อยู่ในพื้นที่ทำงานนั้น และไม่ได้ปิดเรื่องนี้ไว้
     *
     * @return Collection<int, User>
     */
    public static function people(string $topic, ?int $workspace, ?int $own = null): Collection
    {
        $t = Topics::ALL[$topic];
        $ctx = app(WorkspaceContext::class);

        return User::where('is_active', true)->get()->filter(function (User $u) use ($t, $topic, $workspace, $own, $ctx) {
            if (in_array($topic, $u->notify_off ?? [], true) || ($workspace !== null && ! $ctx->allowed($u)->has($workspace))) {
                return false;
            }

            return (! empty($t['own']) && $own === $u->id) || ($t['to'] && collect($t['to'])->contains(fn ($p) => $u->allowedTo($p, $workspace)));
        })->values();
    }

    private static function bell(Collection $users, string $topic, string $title, string $body, string $path): void
    {
        foreach ($users as $u) {
            Notice::create(['user_id' => $u->id, 'topic' => $topic, 'title' => mb_substr($title, 0, 200), 'body' => mb_substr($body, 0, 500), 'url' => mb_substr($path, 0, 300)]);
        }
    }

    /** @return Collection<int, NotifyTarget> */
    private static function targets(Collection $users, string $topic, ?int $workspace, array $rule, bool $groups = true): Collection
    {
        $mine = NotifyTarget::where('is_active', true)->whereIn('user_id', $users->pluck('id'))->whereIn('channel', self::channels($rule))->get();

        return $groups ? $mine->concat(self::groups($rule)->filter(fn ($t) => empty(Topics::ALL[$topic]['private']) && ($t->workspace_id === null || $workspace === null || $t->workspace_id === $workspace))) : $mine;
    }

    private static function groups(array $rule): Collection
    {
        return NotifyTarget::where('is_active', true)->whereNull('user_id')->whereIn('channel', self::channels($rule))->get();
    }

    private static function channels(array $rule): array
    {
        return array_keys(array_filter(['line' => $rule['line'] && Line::on(), 'telegram' => $rule['telegram'] && Telegram::on()]));
    }

    private static function queue(NotifyTarget $t, string $topic, string $text): void
    {
        OutboxMessage::create(['send_key' => (string) Str::uuid(), 'notify_target_id' => $t->id, 'topic' => $topic, 'body' => mb_substr($text, 0, 3800), 'next_at' => now()]);
    }

    /** @return array{0: string, 1: string} หัวเรื่อง และรายการไม่เกิน 5 บรรทัด */
    private static function say(string $topic, array $texts): array
    {
        $t = Topics::ALL[$topic];
        $n = count($texts);
        $more = $n > 5 ? "\nและอีก ".($n - 5).' '.($t['unit'] ?? 'รายการ') : '';

        return [$t['label'].(isset($t['unit']) ? ' '.$n.' '.$t['unit'] : ''), implode("\n", array_slice($texts, 0, 5)).$more];
    }

    /** true = เพิ่งเคยแจ้งเรื่องนี้ */
    private static function mark(string $key): bool
    {
        return DB::table('notify_marks')->insertOrIgnore(['mark' => mb_substr($key, 0, 120), 'created_at' => now()]) === 1;
    }

    /** ส่งเลยหลังตอบหน้าเว็บแล้ว เฉพาะโฮสต์ที่ปิดการเชื่อมต่อก่อนทำงานต่อได้ ที่เหลือรอรอบถัดไปไม่เกิน 1 นาที */
    private static function soon(): void
    {
        if (app()->runningInConsole() || (! function_exists('fastcgi_finish_request') && ! function_exists('litespeed_finish_request'))) {
            return;
        }
        app()->terminating(fn () => rescue(fn () => self::flush(15), null, true));
    }
}
