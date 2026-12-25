<?php

namespace App\Support\Notify;

use App\Models\NotifyTarget;
use App\Models\User;
use App\Models\Workspace;
use App\Services\SettingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/** ผูก LINE หรือ Telegram ด้วยรหัส 6 หลักที่ใช้ได้ครั้งเดียวภายใน 15 นาที */
class Link
{
    private const MINUTES = 15;

    public static function forUser(User $u): string
    {
        return self::code(['user' => $u->id], 'u'.$u->id);
    }

    public static function forGroup(?int $workspace): string
    {
        return self::code(['group' => (int) $workspace], 'g'.(int) $workspace);
    }

    /** ขอซ้ำในเวลาที่รหัสเดิมยังใช้ได้ ได้รหัสเดิม */
    private static function code(array $who, string $slot): string
    {
        $old = Cache::get('notify.slot.'.$slot);
        if ($old && Cache::has('notify.code.'.$old)) {
            return $old;
        }
        do {
            $code = (string) random_int(100000, 999999);
        } while (! Cache::add('notify.code.'.$code, $who, now()->addMinutes(self::MINUTES)));
        Cache::put('notify.slot.'.$slot, $code, now()->addMinutes(self::MINUTES));

        return $code;
    }

    /**
     * ลองใช้รหัสที่ส่งเข้ามาในแชต คืนข้อความตอบกลับ ว่าง = ข้อความนี้ไม่เกี่ยวกับการผูกบัญชี
     */
    public static function take(string $channel, string $address, bool $group, string $text, ?\Closure $name = null): ?string
    {
        if ($address === '' || ! preg_match('/^\s*(?:\/(?:start|link)(?:@\w+)?\s+)?(\d{6})\s*$/u', $text, $m)) {
            return null;
        }
        // กันเดารหัส นับต่อแชต
        if (! RateLimiter::attempt('notify.take.'.$channel.'.'.sha1($address), 6, fn () => true, 600)) {
            return 'ลองหลายครั้งเกินไป รออีก 10 นาทีแล้วขอรหัสใหม่';
        }
        $who = Cache::pull('notify.code.'.$m[1]);
        if (! $who) {
            return 'รหัสนี้ใช้ไม่ได้หรือหมดอายุแล้ว ขอรหัสใหม่ในระบบ';
        }
        if (isset($who['user']) === $group) {
            return $group ? 'รหัสนี้เป็นของคน ส่งรหัสนี้ในแชตส่วนตัว ส่วนกลุ่มขอรหัสที่ ตั้งค่า > แจ้งเตือน' : 'รหัสนี้เป็นของกลุ่ม เพิ่มบัญชีนี้เข้ากลุ่มแล้วส่งรหัสในกลุ่ม';
        }
        $user = isset($who['user']) ? User::where('is_active', true)->find($who['user']) : null;
        if (isset($who['user']) && ! $user) {
            return 'บัญชีนี้ปิดใช้งานแล้ว';
        }
        DB::transaction(function () use ($channel, $address, $user, $who, $name) {
            if ($user) {
                NotifyTarget::where('channel', $channel)->where('user_id', $user->id)->where('address', '<>', $address)->delete();
            }
            NotifyTarget::updateOrCreate(['channel' => $channel, 'address' => $address], ['user_id' => $user?->id, 'workspace_id' => ($who['group'] ?? 0) ?: null, 'name' => $name ? $name() : null, 'is_active' => true, 'last_error' => null]);
        });

        return $user ? 'ผูกบัญชีของ '.$user->name.' แล้ว แจ้งเตือนจาก '.setting('org.name', config('dealone.name')).' จะมาที่นี่'
            : 'กลุ่มนี้จะได้รับแจ้งเตือนของ '.(($who['group'] ?? 0) ? 'พื้นที่ '.Workspace::whereKey($who['group'])->value('name') : 'ทุกพื้นที่ทำงาน');
    }

    /** อ่านข้อความล่าสุดของบอต Telegram คืนจำนวนที่ผูกได้ ว่าง = ถามไม่ได้ */
    public static function pull(): ?int
    {
        $lock = Cache::lock('notify.tg_pull', 20);
        if (! $lock->get()) {
            return 0;
        }
        try {
            $list = Telegram::updates((int) setting('notify.tg_offset', '0'));
            if ($list === null) {
                return null;
            }
            $n = 0;
            foreach ($list as $u) {
                $say = self::take('telegram', $u['chat'], $u['type'] !== 'private', $u['text'], fn () => $u['name'] ?: null);
                if ($say !== null) {
                    Telegram::send($u['chat'], $say, '');
                    $n += str_contains($say, 'แล้ว แจ้งเตือน') || str_starts_with($say, 'กลุ่มนี้') ? 1 : 0;
                }
            }
            if ($list) {
                app(SettingService::class)->setMany(['notify.tg_offset' => (string) (max(array_column($list, 'id')) + 1)]);
            }

            return $n;
        } finally {
            $lock->release();
        }
    }
}
