<?php

namespace App\Http\Controllers;

use App\Models\NotifyTarget;
use App\Support\Notify\Line;
use App\Support\Notify\Link;
use Illuminate\Http\Request;

/** LINE แจ้งเหตุการณ์ของ OA: รับรหัสผูกบัญชี และรู้ว่าใครบล็อกหรือกลุ่มไหนเอาบอตออก */
class LineHookController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! Line::signed($request->getContent(), $request->header('x-line-signature'))) {
            return response()->json(['ok' => false], 403);
        }
        foreach (array_slice((array) $request->json('events', []), 0, 50) as $e) {
            rescue(fn () => $this->event((array) $e));
        }

        return response()->json(['ok' => true]);
    }

    private function event(array $e): void
    {
        $s = (array) ($e['source'] ?? []);
        $kind = (string) ($s['type'] ?? '');
        $id = (string) ($s[$kind.'Id'] ?? '');
        if (! preg_match('/^[UCR][0-9a-f]{32}$/', $id)) {
            return;
        }
        $type = $e['type'] ?? '';
        if (in_array($type, ['unfollow', 'leave'], true)) {
            NotifyTarget::where('channel', 'line')->where('address', $id)->update(['is_active' => false, 'last_error' => $type === 'leave' ? 'เอาบัญชีนี้ออกจากกลุ่มแล้ว' : 'ผู้ใช้บล็อกบัญชีนี้แล้ว']);

            return;
        }
        // คนทั่วไปก็คุยกับ OA นี้ได้ จึงตอบเฉพาะข้อความที่เป็นรหัส
        $say = $type === 'message' && ($e['message']['type'] ?? '') === 'text' ? Link::take('line', $id, $kind !== 'user', (string) ($e['message']['text'] ?? ''), fn () => Line::nameOf($s)) : null;
        if ($say !== null && ! empty($e['replyToken'])) {
            Line::reply((string) $e['replyToken'], $say);
        }
    }
}
