<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\CalendarFeed;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;

/** ลิงก์ปฏิทินส่วนตัว เปิดโดยไม่ต้องเข้าสู่ระบบ สร้างใหม่แล้วลิงก์เดิมใช้ไม่ได้ทันที */
class CalendarFeedController extends Controller
{
    public function __construct(private CalendarFeed $feed, private Audit $audit) {}

    public function show(string $key)
    {
        $u = CalendarFeed::owner($key) ?? abort(404);

        return response($this->feed->text($u), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Content-Disposition' => 'inline; filename="dealone.ics"', 'Cache-Control' => 'private, max-age=300', 'X-Robots-Tag' => 'noindex']);
    }

    public function store(Request $request)
    {
        $new = $request->user()->ics_hash === null;
        $this->feed->make($request->user());
        $this->audit->log('user.calendar', $new ? 'สร้างลิงก์ปฏิทินส่วนตัว' : 'เปลี่ยนลิงก์ปฏิทินส่วนตัว');

        return Ui::done($new ? 'สร้างลิงก์แล้ว' : 'ได้ลิงก์ใหม่แล้ว ลิงก์เดิมใช้ไม่ได้อีก', to: route('account').'#calendar');
    }

    public function destroy(Request $request)
    {
        $this->feed->drop($request->user());
        $this->audit->log('user.calendar', 'ปิดลิงก์ปฏิทินส่วนตัว');

        return Ui::done('ปิดลิงก์แล้ว', to: route('account').'#calendar');
    }
}
