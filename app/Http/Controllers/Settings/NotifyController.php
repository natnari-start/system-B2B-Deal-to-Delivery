<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\NotifyTarget;
use App\Models\OutboxMessage;
use App\Services\Audit;
use App\Services\WorkspaceContext;
use App\Services\SettingService;
use App\Support\Notify\Line;
use App\Support\Notify\Link;
use App\Support\Notify\Telegram;
use App\Support\Notify\Topics;
use App\Support\Ui\Ui;
use App\Support\WebCron;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** ช่องทางแจ้งเตือน เรื่องที่แจ้ง และกลุ่มที่รับ */
class NotifyController extends Controller
{
    private const KEYS = ['line' => ['notify.line_token', 'notify.line_id', 'notify.line_name', 'notify.line_secret'], 'telegram' => ['notify.tg_token', 'notify.tg_id', 'notify.tg_name', 'notify.tg_offset']];

    public function __construct(private SettingService $settings, private Audit $audit) {}

    public function edit(WorkspaceContext $ctx): View
    {
        return view('settings.notify', [
            'rules' => collect(Topics::ALL)->map(fn ($t, $k) => Topics::rule($k))->all(), 'spaces' => $ctx->allowed(),
            'targets' => NotifyTarget::with('user', 'workspace')->orderByRaw('user_id is null desc')->orderBy('id')->get(), 'mine' => NotifyTarget::where('user_id', auth()->id())->where('is_active', true)->pluck('channel')->all(),
            'log' => OutboxMessage::with('target.user')->latest('id')->limit(8)->get(), 'quota' => Line::quota(), 'cron' => WebCron::realCronAlive(), 'hook' => route('hooks.line'), 'https' => str_starts_with(route('hooks.line'), 'https://'),
        ]);
    }

    public function update(Request $request)
    {
        $d = $request->validate(['hour' => ['required', 'integer', 'between:5,20'], 'rule' => ['required', 'array'], 'rule.*' => ['array'], 'rule.*.bell' => ['nullable', 'boolean'], 'rule.*.line' => ['nullable', 'boolean'], 'rule.*.telegram' => ['nullable', 'boolean'], 'rule.*.days' => ['nullable', 'string', 'max:40', 'regex:/^\s*\d{1,3}(\s*,\s*\d{1,3}){0,4}\s*$/']], ['rule.*.days.regex' => 'ใส่ตัวเลขคั่นด้วยจุลภาค เช่น 7,3,1'], ['hour' => 'เวลา']);
        $out = [];
        foreach (Topics::ALL as $k => $t) {
            $r = $d['rule'][$k] ?? null;
            $old = Topics::rule($k);
            $out[$k] = $r === null ? ['days' => implode(',', $old['days'])] + $old : ['bell' => (int) ! empty($r['bell']), 'line' => (int) ! empty($r['line']), 'telegram' => (int) ! empty($r['telegram'])] + (isset($t['days']) ? ['days' => implode(',', Topics::days($r['days'] ?? '') ?: Topics::days($t['days'][0]))] : []);
        }
        if ($c = $this->settings->setMany(['notify.hour' => (string) $d['hour'], 'notify.rules' => json_encode($out)])) {
            $this->audit->log('setting.notify', 'แก้เรื่องที่แจ้งเตือน', array_diff_key($c, ['notify.rules' => 1]));
        }

        return Ui::done('บันทึกการแจ้งเตือนแล้ว');
    }

    /** ใส่กุญแจของช่องทาง ถามเจ้าของบริการก่อนบันทึกว่าใช้ได้จริง */
    public function channel(Request $request, string $channel)
    {
        $line = $channel === 'line';
        $has = setting(self::KEYS[$channel][0]) !== null;
        $d = $request->validate(['token' => [$has ? 'nullable' : 'required', 'string', 'max:400'], 'secret' => [$line && setting('notify.line_secret') === null ? 'required' : 'nullable', 'string', 'regex:/^[0-9a-f]{32}$/i']], ['secret.regex' => 'Channel secret มี 32 ตัว ดูที่แท็บ Basic settings'], ['token' => $line ? 'Channel access token' : 'token ของบอต', 'secret' => 'Channel secret']);
        $v = [];
        if ($t = preg_replace('/\s+/', '', (string) ($d['token'] ?? ''))) {
            if (! preg_match($line ? '#^[A-Za-z0-9+/=_.\-]{40,}$#' : '/^\d{5,}:[A-Za-z0-9_\-]{30,}$/', $t)) {
                throw ValidationException::withMessages(['token' => $line ? 'Channel access token ไม่ครบ คัดลอกใหม่ทั้งชุด' : 'token ของบอตไม่ครบ รูปแบบคือ ตัวเลข:ตัวอักษร']);
            }
            $info = $line ? Line::info($t) : Telegram::info($t);
            if (! $info || ! $info['ok']) {
                throw ValidationException::withMessages(['token' => $info === null ? 'โฮสต์นี้ต่อ '.NotifyTarget::CHANNELS[$channel][0].' ไม่ได้ ลองใหม่หรือถามผู้ให้บริการโฮสต์' : NotifyTarget::CHANNELS[$channel][0].' ไม่รับ token นี้ คัดลอกใหม่อีกครั้ง']);
            }
            $v += [self::KEYS[$channel][0] => Crypt::encryptString($t), self::KEYS[$channel][1] => $info['id'], self::KEYS[$channel][2] => $info['name']] + ($line ? [] : ['notify.tg_offset' => null]);
        }
        if ($line && ! empty($d['secret'])) {
            $v['notify.line_secret'] = Crypt::encryptString(strtolower($d['secret']));
        }
        if ($v) {
            $this->settings->setMany($v);
            $this->audit->log('setting.notify', 'ใส่กุญแจ '.NotifyTarget::CHANNELS[$channel][0]); // ไม่ลงค่ากุญแจในบันทึก
        }
        if ($line) {
            $url = route('hooks.line');
            $set = str_starts_with($url, 'https://') && Line::setWebhook($url);

            return Ui::done($set ? 'เชื่อม LINE แล้ว และตั้ง Webhook URL ให้แล้ว เปิด Use webhook ที่ LINE Developers อีกจุดเดียว' : 'บันทึกแล้ว นำ Webhook URL ไปใส่ที่ LINE Developers เอง');
        }

        return Ui::done('เชื่อม Telegram แล้ว ผูกบัญชีของตัวเองที่หน้าบัญชีของฉัน');
    }

    public function off(string $channel)
    {
        $this->settings->setMany(array_fill_keys(self::KEYS[$channel], null));
        OutboxMessage::where('status', 'wait')->whereHas('target', fn ($q) => $q->where('channel', $channel))->update(['status' => 'failed', 'error' => 'ปิดช่องทางนี้แล้ว']);
        $this->audit->log('setting.notify', 'เลิกใช้ '.NotifyTarget::CHANNELS[$channel][0]);

        return Ui::done('เลิกใช้ '.NotifyTarget::CHANNELS[$channel][0].' แล้ว บัญชีที่ผูกไว้ยังอยู่');
    }

    /** ส่งถึงตัวเองเท่านั้น */
    public function test(string $channel)
    {
        $t = NotifyTarget::where('channel', $channel)->where('user_id', auth()->id())->first();
        if (! $t) {
            return Ui::fail('ผูก '.NotifyTarget::CHANNELS[$channel][0].' ของตัวเองที่หน้าบัญชีของฉันก่อน แล้วค่อยทดสอบ');
        }
        $text = 'ทดสอบแจ้งเตือนจาก '.setting('org.name', config('dealone.name'));
        $r = $channel === 'line' ? Line::send($t->address, $text, (string) Str::uuid()) : Telegram::send($t->address, $text, '');
        $t->update(['last_error' => $r['error']] + ($r['ok'] ? ['is_active' => true] : []));

        return $r['ok'] ? Ui::done('ส่งแล้ว ดูที่ '.NotifyTarget::CHANNELS[$channel][0]) : Ui::fail((string) $r['error']);
    }

    /** ขอรหัสของกลุ่ม หรือตรวจว่ากลุ่ม Telegram ส่งรหัสมาแล้ว */
    public function group(Request $request, WorkspaceContext $ctx)
    {
        if ($request->boolean('check')) {
            $n = Telegram::on() ? Link::pull() : 0;

            return $n === null ? Ui::fail('ถาม Telegram ไม่ได้ ลองใหม่อีกครั้ง') : Ui::done('ตรวจแล้ว', to: route('settings.notify').'#targets');
        }
        $b = (int) $request->input('workspace_id');

        return response()->json(['ok' => true, 'code' => Link::forGroup($ctx->allowed()->has($b) ? $b : null)]);
    }

    public function drop(int $target)
    {
        $target = NotifyTarget::findOrFail($target);
        $target->delete();
        $this->audit->log('setting.notify', 'ลบปลายทางแจ้งเตือน '.NotifyTarget::CHANNELS[$target->channel][0].' '.$target->name);

        return Ui::done('ลบปลายทางแล้ว');
    }
}
