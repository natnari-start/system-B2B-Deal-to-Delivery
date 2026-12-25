<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\Forget;
use App\Services\SettingService;
use App\Support\Privacy;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrivacyController extends Controller
{
    private const MONTHS = [12, 24, 36, 60];

    public function edit()
    {
        $m = Forget::months();

        return view('settings.privacy', ['script' => Privacy::raw(), 'months' => $m, 'starts' => Forget::startsOn(), 'due' => $m ? Forget::due(Forget::WARN)->count() : 0,
            'rows' => $m ? Forget::due(Forget::WARN)->with(['lead' => fn ($q) => $q->withTrashed(), 'workspace'])->orderBy('contacts.updated_at')->limit(10)->get() : collect(),
            'try' => collect(self::MONTHS)->map(fn ($n) => Forget::due(0, $n)->count())->all()]);
    }

    /** เปิดหรือลดเวลาแล้วรออีก 7 วันค่อยลบจริง ทีมจะได้เห็นคำเตือนก่อน */
    public function keep(Request $request, SettingService $settings, Audit $audit)
    {
        $d = $request->validate(['months' => ['required', Rule::in([0, ...self::MONTHS])], 'keep_won' => ['required', 'boolean']], [], ['months' => 'ระยะเวลา']);
        $was = Forget::months();
        $new = (int) $d['months'];
        $tight = $new && (! $was || $new < $was || (Forget::keepWon() && ! $d['keep_won']));
        $c = $settings->setMany(['privacy.months' => (string) $new, 'privacy.keep_won' => $d['keep_won'] ? '1' : '0'] + ($tight ? ['privacy.from' => today()->addDays(Forget::WARN)->toDateString()] : []));
        if ($c) {
            $audit->log('setting.privacy', $new ? 'ลบข้อมูลผู้ติดต่อที่ไม่เคลื่อนไหวเกิน '.$new.' เดือน' : 'ปิดการลบข้อมูลผู้ติดต่ออัตโนมัติ', $c);
        }

        return Ui::done($new ? 'บันทึกแล้ว'.($tight ? ' เริ่มลบวันที่ '.Ui::date(today()->addDays(Forget::WARN), 'long') : '') : 'บันทึกแล้ว ระบบจะไม่ลบอัตโนมัติ');
    }

    public function update(Request $request, SettingService $settings, Audit $audit)
    {
        $d = $request->validate(['script' => ['required', 'string', 'max:1500'], 'contact' => ['nullable', 'string', 'max:200'], 'url' => ['nullable', 'string', 'max:300', 'regex:#^https?://[^\s]+$#i']],
            ['url.regex' => 'ลิงก์ต้องขึ้นต้นด้วย http หรือ https'], ['script' => 'บทพูด', 'contact' => 'ช่องทางติดต่อ', 'url' => 'ลิงก์ประกาศ']);
        if ($c = $settings->setMany(['privacy.script' => $d['script'], 'privacy.contact' => $d['contact'] ?? null, 'privacy.url' => $d['url'] ?? null])) {
            $audit->log('setting.privacy', 'แก้ข้อความแจ้งเจ้าของข้อมูล', $c);
        }

        return Ui::done('บันทึกแล้ว');
    }
}
