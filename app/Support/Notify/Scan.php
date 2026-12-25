<?php

namespace App\Support\Notify;

use App\Models\Activity;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\DealPayment;
use App\Models\Invitation;
use App\Models\User;
use App\Services\Forget;
use App\Support\DbBackup;
use App\Support\Money;
use App\Support\Privacy;
use Illuminate\Support\Carbon;

/**
 * หาเรื่องที่ต้องแจ้งของวันนี้ key มีช่วงวันอยู่ด้วย เรื่องเดิมจึงแจ้งอีกครั้งเมื่อเข้าช่วงถัดไปเท่านั้น
 * เลยกำหนดแล้วเตือนซ้ำทุก 7 วัน
 */
class Scan
{
    /** @return array<int, array{key: string, workspace: ?int, text: string, own?: ?int}> */
    public static function topic(string $topic, array $days): array
    {
        return self::{$topic}($days);
    }

    /** ช่วงที่ต้องแจ้ง ว่าง = ยังไม่ถึง @return ?array{0: string, 1: string} [ช่วง, คำบอกเวลา] */
    public static function stage(Carbon $due, array $days): ?array
    {
        $left = (int) today()->diffInDays($due->copy()->startOfDay(), false);
        if ($left < 0) {
            return ['late'.intdiv(-$left, 7), 'เลยมา '.-$left.' วัน'];
        }
        $hit = array_filter($days, fn ($d) => $d >= $left);

        return $hit ? [(string) min($hit), $left === 0 ? 'ครบวันนี้' : 'เหลือ '.$left.' วัน'] : null;
    }

    private static function invite(array $days): array
    {
        $out = [];
        foreach (Invitation::open()->where('expires_at', '>', now())->whereRelation('workspace', 'is_active', true)->with('workspace')->orderBy('expires_at')->get() as $i) {
            if ($s = self::stage($i->expires_at, $days)) {
                $out[] = ['key' => $i->id.':'.$i->expires_at->timestamp.':'.$s[0], 'workspace' => $i->workspace_id, 'text' => $i->email.' ใน '.$i->workspace->name.' '.$s[1]];
            }
        }

        return $out;
    }

    private static function task(array $days): array
    {
        $out = [];
        foreach (Activity::open()->alive()->whereRelation('workspace', 'is_active', true)->whereNotNull('assignee_id')->whereDate('starts_at', '<=', today()->addDays(max([0, ...$days])))->with('lead')->orderBy('starts_at')->limit(1000)->get() as $a) {
            if ($s = self::stage($a->starts_at, $days)) {
                $out[] = ['key' => $a->id.':'.$a->starts_at->format('Ymd').':'.$s[0], 'workspace' => $a->workspace_id, 'own' => $a->assignee_id, 'text' => ($a->has_time ? $a->starts_at->format('H:i').' ' : '').$a->title.($a->lead ? ' '.$a->lead->company : '').($s[1] === 'ครบวันนี้' ? '' : ' '.$s[1])];
            }
        }

        return $out;
    }

    /** ดีลที่ไม่มีงานค้างเลย นับจากงานล่าสุดปิดไป หรือวันที่ดีลขยับครั้งล่าสุด เตือนซ้ำทุก 7 วัน */
    private static function idle(array $days): array
    {
        $min = $days[0] ?? 1;
        $out = [];
        foreach (Deal::idle()->alive()->whereRelation('workspace', 'is_active', true)->with('lead')->withMax('activities as act_at', 'updated_at')->withMax('logs as log_at', 'created_at')->orderBy('id')->limit(1000)->get() as $d) {
            $since = Carbon::parse(max((string) $d->act_at, (string) $d->log_at, $d->created_at->toDateTimeString()));
            $n = (int) $since->copy()->startOfDay()->diffInDays(today());
            if ($n >= $min) {
                $out[] = ['key' => $d->id.':'.$since->format('Ymd').':'.intdiv($n - $min, 7), 'workspace' => $d->workspace_id, 'own' => $d->lead->owner_id, 'text' => $d->name.' ของ '.$d->lead->company];
            }
        }

        return $out;
    }

    private static function quiet(array $days): array
    {
        $min = max(1, $days[0] ?? 14);
        $rows = Deal::quiet($min)->alive()->whereRelation('workspace', 'is_active', true)->with('lead')->orderBy('id')->limit(1000)->get();
        $out = [];
        foreach (Deal::heard($rows) as $id => $at) {
            $d = $rows->find($id);
            $n = (int) $at->copy()->startOfDay()->diffInDays(today());
            $out[] = ['key' => $id.':'.$at->format('Ymd').':'.intdiv($n - $min, 7), 'workspace' => $d->workspace_id, 'own' => $d->lead->owner_id, 'text' => $d->lead->company.' ไม่ได้คุย '.$n.' วัน ('.$d->name.')'];
        }

        return $out;
    }

    private static function pay(array $days): array
    {
        $out = [];
        foreach (DealPayment::whereColumn('paid', '<', 'amount')->whereDate('due_on', '<=', today()->addDays(max([0, ...$days])))->whereHas('deal', fn ($d) => $d->alive()->where('status', '<>', 'lost')->whereRelation('workspace', 'is_active', true))->with('deal.lead')->orderBy('due_on')->limit(500)->get() as $p) {
            if ($s = self::stage($p->due_on, $days)) {
                $out[] = ['key' => $p->id.':'.$p->due_on->format('Ymd').':'.$s[0], 'workspace' => $p->deal->workspace_id, 'own' => $p->deal->lead->owner_id, 'text' => $p->deal->lead->company.' '.$p->label.' ค้าง '.Money::show($p->amount - $p->paid).' '.$s[1]];
            }
        }

        return $out;
    }

    private static function inform(array $days): array
    {
        $out = [];
        foreach (Contact::uninformed()->whereRelation('workspace', 'is_active', true)->with('lead')->whereDate('got_on', '<=', today()->subDays(Privacy::DAYS - max([0, ...$days])))->orderBy('got_on')->limit(500)->get() as $c) {
            if ($s = self::stage($c->informBy(), $days)) {
                $out[] = ['key' => $c->id.':'.$c->got_on->format('Ymd').':'.$s[0], 'workspace' => $c->workspace_id, 'own' => $c->lead->owner_id, 'text' => $c->name.' ของ '.$c->lead->company.' '.$s[1]];
            }
        }

        return $out;
    }

    /** เตือนก่อนลบจริง 7 วัน รวมเป็นจำนวนต่อทีม ไม่ใส่ชื่อคน */
    private static function forget(array $days): array
    {
        if (! Forget::months()) {
            return [];
        }
        $out = [];
        foreach (Forget::due(Forget::WARN)->whereRelation('workspace', 'is_active', true)->toBase()->selectRaw('contacts.workspace_id w, count(*) n')->groupBy('contacts.workspace_id')->get() as $r) {
            $out[] = ['key' => $r->w.':'.today()->format('oW'), 'workspace' => (int) $r->w, 'text' => $r->n.' คน ภายใน 7 วัน ถ้ายังติดต่ออยู่ให้บันทึกการโทรหรืองาน'];
        }

        return $out;
    }

    private static function backup(array $days): array
    {
        $max = $days[0] ?? 14;
        $last = DbBackup::list()[0]['time'] ?? User::min('created_at');
        $age = $last === null ? 0 : (int) (is_int($last) ? Carbon::createFromTimestamp($last) : Carbon::parse($last))->startOfDay()->diffInDays(today());

        return $age >= $max ? [['key' => today()->subDays($age)->format('Ymd').':'.intdiv($age - $max, 7), 'workspace' => null, 'text' => 'ครั้งล่าสุด '.$age.' วันก่อน']] : [];
    }
}
