<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\SettingService;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** ข้อมูลองค์กรและโลโก้ ใช้บนเมนู หน้าเข้าสู่ระบบ และอีเมลของระบบ */
class OrgController extends Controller
{
    public const FIELDS = ['name', 'phone', 'email', 'address'];

    public function edit(): View
    {
        return view('settings.org', ['logo' => setting('org.logo')]);
    }

    public function update(Request $request, SettingService $settings, Audit $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ], ['logo.max' => 'โลโก้ต้องไม่เกิน 2 MB'], ['name' => 'ชื่อองค์กร']);

        $values = [];
        foreach (self::FIELDS as $f) {
            $values['org.'.$f] = $data[$f] ?? null;
        }
        $old = setting('org.logo');
        if ($request->hasFile('logo')) {
            $values['org.logo'] = $request->file('logo')->store('org', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $values['org.logo'] = null;
        }

        $changes = $settings->setMany($values);
        if ($old && array_key_exists('org.logo', $changes)) {
            Storage::disk('public')->delete($old);
        }
        if ($changes) {
            $audit->log('setting.org', 'แก้ข้อมูลองค์กร', $changes);
        }

        return Ui::done('บันทึกข้อมูลองค์กรแล้ว');
    }
}
