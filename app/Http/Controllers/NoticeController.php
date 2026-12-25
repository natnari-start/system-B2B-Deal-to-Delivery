<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Models\NotifyTarget;
use App\Support\Notify\Link;
use App\Support\Notify\Telegram;
use App\Support\Notify\Topics;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** กระดิ่งของฉัน และการผูก LINE หรือ Telegram ของตัวเอง */
class NoticeController extends Controller
{
    public function index(): View
    {
        return view('notices.index', ['rows' => Notice::mine()->when(Ui::q('k') === 'new', fn ($q) => $q->whereNull('read_at'))->latest('id')->paginate(Ui::perPage([20, 50, 100])), 'new' => Notice::mine()->whereNull('read_at')->count()]);
    }

    public function open(int $notice)
    {
        $n = Notice::mine()->findOrFail($notice);
        $n->read_at ??= now();
        $n->save();

        return redirect($n->url ? url($n->url) : route('notices.index'));
    }

    public function read()
    {
        Notice::mine()->whereNull('read_at')->update(['read_at' => now()]);

        return Ui::done('อ่านทั้งหมดแล้ว');
    }

    /** ปิดเรื่องที่ไม่อยากรับ เฉพาะของตัวเอง */
    public function topics(Request $request)
    {
        $on = (array) $request->input('topic', []);
        $request->user()->update(['notify_off' => array_values(array_filter(array_keys(Topics::ALL), fn ($k) => array_key_exists($k, $on) && ! filter_var($on[$k], FILTER_VALIDATE_BOOL)))]);

        return Ui::done('บันทึกเรื่องที่แจ้งเตือนแล้ว');
    }

    public function code(Request $request, string $channel)
    {
        abort_unless($this->ready($channel), 404);
        $code = Link::forUser($request->user());

        return response()->json(['ok' => true, 'code' => $code, 'url' => self::chat($channel, $code)]);
    }

    /** กดหลังส่งรหัสในแชตแล้ว */
    public function check(Request $request, string $channel)
    {
        abort_unless($this->ready($channel), 404);
        if ($channel === 'telegram' && Link::pull() === null) {
            return Ui::fail('ถาม Telegram ไม่ได้ ลองใหม่อีกครั้ง ถ้ายังไม่ได้ บอตนี้อาจถูกระบบอื่นใช้อยู่');
        }
        $t = NotifyTarget::where('channel', $channel)->where('user_id', $request->user()->id)->where('is_active', true)->first();

        return $t ? Ui::done('ผูก '.NotifyTarget::CHANNELS[$channel][0].' แล้ว', to: route('account').'#notify') : Ui::fail('ยังไม่เห็นรหัส ส่งรหัสในแชตก่อน แล้วรอสักครู่จึงกดอีกครั้ง');
    }

    public function drop(Request $request, string $channel)
    {
        NotifyTarget::where('channel', $channel)->where('user_id', $request->user()->id)->delete();

        return Ui::done('เลิกผูก '.NotifyTarget::CHANNELS[$channel][0].' แล้ว');
    }

    /** ลิงก์เปิดแชต */
    public static function chat(string $channel, ?string $code = null): ?string
    {
        $id = setting($channel === 'line' ? 'notify.line_id' : 'notify.tg_id');

        return $id === null ? null : ($channel === 'line' ? 'https://line.me/R/ti/p/'.rawurlencode($id) : 'https://t.me/'.rawurlencode($id).($code ? '?start='.$code : ''));
    }

    private function ready(string $channel): bool
    {
        return setting($channel === 'line' ? 'notify.line_token' : 'notify.tg_token') !== null;
    }
}
