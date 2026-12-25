<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Audit;
use App\Services\SettingService;
use App\Services\Theme;
use App\Support\Permissions;
use App\Support\Storefront;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** เปิดปิดและตกแต่งหน้าเว็บแคตตาล็อก */
class WebController extends Controller
{
    public function edit(): View
    {
        return view('settings.web', ['n' => Storefront::products()->count(), 'space' => Storefront::space(), 'spaces' => Workspace::where('is_active', true)->orderBy('id')->pluck('name', 'id')->all(), 'people' => $this->people()]);
    }

    public function update(Request $request, SettingService $settings, Audit $audit, Theme $theme)
    {
        $d = $request->validate([
            'on' => ['required', 'boolean'], 'vendor' => ['required', 'boolean'], 'workspace' => ['required', Rule::exists('workspaces', 'id')->where('is_active', true)], 'owner' => ['nullable', Rule::in(array_keys($this->people()))],
            'title' => ['nullable', 'string', 'max:80'], 'intro' => ['nullable', 'string', 'max:200'], 'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:120'], 'line' => ['nullable', 'string', 'max:200'], 'facebook' => ['nullable', 'url:https', 'max:200'],
            'hours' => ['nullable', 'string', 'max:200'], 'about' => ['nullable', 'string', 'max:2000'], 'privacy' => ['nullable', 'string', 'max:6000'],
        ], ['color.regex' => 'รหัสสีต้องเป็นรูปแบบ #RRGGBB เช่น #1F6FEB', 'facebook.url' => 'ใส่ลิงก์ที่ขึ้นต้นด้วย https://'], ['workspace' => 'พื้นที่ทำงาน', 'owner' => 'คนรับลีด', 'title' => 'หัวเรื่อง', 'intro' => 'ประโยคแนะนำ', 'phone' => 'เบอร์โทร', 'email' => 'อีเมล', 'hours' => 'เวลาทำการ']);
        $v = ['web.on' => $d['on'] ? '1' : '0', 'web.vendor' => $d['vendor'] ? '1' : '0', 'web.color' => ($d['color'] ?? null) ? $theme->resolve('custom', $d['color'])['hex'] : null];
        foreach (['workspace', 'owner', 'title', 'intro', 'phone', 'email', 'line', 'facebook', 'hours', 'about', 'privacy'] as $k) {
            $v['web.'.$k] = isset($d[$k]) && $d[$k] !== '' ? (string) $d[$k] : null;
        }
        if ($changes = $settings->setMany($v)) {
            $audit->log('setting.web', $d['on'] ? 'แก้หน้าเว็บแคตตาล็อก' : 'ปิดหน้าเว็บแคตตาล็อก', array_diff_key($changes, ['web.privacy' => 1, 'web.about' => 1]));
        }

        return Ui::done($d['on'] ? 'บันทึกแล้ว หน้าเว็บเปิดอยู่' : 'บันทึกแล้ว หน้าเว็บปิดอยู่');
    }

    /** @return array<int, string> คนที่แก้ลีดได้อย่างน้อย 1 พื้นที่ */
    private function people(): array
    {
        $ws = Workspace::where('is_active', true)->pluck('id');

        return User::where('is_active', true)->orderBy('name')->get()->filter(fn ($u) => $u->isOwner() || $ws->contains(fn ($w) => $u->allowedTo(Permissions::EDIT, $w)))->pluck('name', 'id')->all();
    }
}
