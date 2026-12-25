<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AiRun;
use App\Services\Ai\AiFailed;
use App\Services\Ai\Assistant;
use App\Services\Ai\OpenRouter;
use App\Services\Ai\Probe;
use App\Services\Audit;
use App\Services\SettingService;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/** คีย์ โมเดล และเพดานของ AI คีย์เก็บแบบเข้ารหัส ไม่แสดงซ้ำ */
class AiSettingController extends Controller
{
    public function __construct(private SettingService $settings, private Audit $audit, private OpenRouter $ai) {}

    public function edit()
    {
        $models = [];
        $error = null;
        if (OpenRouter::key()) {
            try {
                $models = OpenRouter::safe(fn () => $this->ai->models());
            } catch (AiFailed $e) {
                $error = $e->getMessage();
            }
        }
        $month = fn () => AiRun::where('ai_runs.created_at', '>=', now()->startOfMonth());

        return view('settings.ai', ['has' => OpenRouter::key() !== null, 'on' => OpenRouter::on(), 'models' => $models, 'error' => $error, 'spent' => Assistant::spent() / 1e6, 'cap' => Assistant::cap(),
            'jobs' => $month()->selectRaw("job, count(*) n, sum(cost) c, sum(case when status = 'failed' then 1 else 0 end) f, sum(case when verdict = 'used' then 1 else 0 end) u")->groupBy('job')->toBase()->get()->keyBy('job'),
            'people' => $month()->join('users', 'users.id', '=', 'ai_runs.user_id')->selectRaw('users.name, count(*) n, sum(cost) c')->groupBy('users.id', 'users.name')->orderByDesc('c')->orderByDesc('n')->limit(10)->toBase()->get()]);
    }

    public function key(Request $request)
    {
        $k = trim($request->validate(['key' => ['required', 'string', 'max:300', 'regex:/^\s*[A-Za-z0-9_\-]+\s*$/']], ['key.regex' => 'คีย์มีได้เฉพาะตัวอักษรอังกฤษ ตัวเลข และขีด'], ['key' => 'คีย์'])['key']);
        try {
            $x = OpenRouter::safe(fn () => $this->ai->check($k));
        } catch (AiFailed $e) {
            throw ValidationException::withMessages(['key' => $e->getMessage()]);
        }
        $this->settings->setMany(['ai.key' => Crypt::encryptString($k), 'ai.on' => '1']);
        $this->audit->log('setting.ai', 'ใส่คีย์ AI ใหม่');

        return Ui::done('คีย์ใช้ได้'.($x['left'] !== null ? ' วงเงินคงเหลือของคีย์ '.number_format($x['left'], 2).' ดอลลาร์' : '').(setting('ai.model') ? '' : ' เลือกโมเดลต่อได้เลย'));
    }

    public function update(Request $request)
    {
        $d = $request->validate(['model' => ['required', 'string', 'max:120'], 'cap' => ['required', 'numeric', 'between:0,10000'], 'daily' => ['required', 'integer', 'between:1,1000'], 'on' => ['required', 'boolean']], [], ['model' => 'โมเดล', 'cap' => 'เพดานต่อเดือน', 'daily' => 'จำนวนครั้งต่อวัน']);
        try {
            $m = OpenRouter::safe(fn () => $this->ai->models())[$d['model']] ?? throw ValidationException::withMessages(['model' => 'โมเดลนี้ไม่มีผู้ให้บริการที่ผ่านเงื่อนไขแล้ว เลือกใหม่']);
        } catch (AiFailed $e) {
            throw ValidationException::withMessages(['model' => $e->getMessage()]);
        }
        $x = $this->settings->setMany(['ai.model' => $d['model'], 'ai.max_param' => $m['max'], 'ai.reason' => $m['reason'] ? '1' : '0', 'ai.cap' => $d['cap'], 'ai.daily' => $d['daily'], 'ai.on' => $d['on'] ? '1' : '0']);
        unset($x['ai.max_param'], $x['ai.reason']);
        if ($x) {
            $this->audit->log('setting.ai', 'แก้ตั้งค่า AI', $x);
        }

        return Ui::done('บันทึกแล้ว กดทดสอบโมเดลก่อนให้ทีมใช้');
    }

    /** ลองกับข้อมูลสมมติ ตรวจด้วยกฎเดียวกับของจริง */
    public function test(Probe $probe)
    {
        try {
            $r = OpenRouter::safe(fn () => $probe->run());
        } catch (AiFailed $e) {
            return Ui::fail('ไม่ผ่าน: '.$e->getMessage());
        }

        return Ui::done('ผ่าน ตอบไทยได้ อ้างหลักฐานถูก ใช้ '.$r['seconds'].' วินาที ราคา '.number_format($r['cost'] / 1e6, 4).' ดอลลาร์');
    }

    public function refresh()
    {
        try {
            $n = count(OpenRouter::safe(fn () => $this->ai->models(true)));
        } catch (AiFailed $e) {
            return Ui::fail($e->getMessage());
        }

        return Ui::done('อัปเดตรายชื่อแล้ว มี '.$n.' โมเดลที่ผ่านเงื่อนไข');
    }

    public function off()
    {
        $this->settings->setMany(['ai.key' => null]);
        $this->audit->log('setting.ai', 'ลบคีย์ AI');

        return Ui::done('ลบคีย์แล้ว ทีมทำทุกงานต่อด้วยมือได้');
    }
}
