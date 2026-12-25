<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\SettingService;
use App\Services\Theme;
use App\Support\SettingsHub;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HubController extends Controller
{
    public function index(): View
    {
        return view('settings.hub', ['groups' => SettingsHub::groups()]);
    }

    public function appearance(Theme $theme): View
    {
        return view('settings.appearance', ['presets' => Theme::PRESETS, 'current' => $theme->current(), 'theme' => $theme]);
    }

    public function updateAppearance(Request $request, SettingService $settings, Audit $audit)
    {
        $data = $request->validate([
            'theme' => ['required', Rule::in([...array_keys(Theme::PRESETS), 'custom'])],
            'theme_color' => ['exclude_unless:theme,custom', 'required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], ['theme_color.regex' => 'รหัสสีต้องเป็นรูปแบบ #RRGGBB เช่น #1F6FEB']);

        $changes = $settings->setMany(['ui.theme' => $data['theme'], 'ui.theme_color' => strtoupper($data['theme_color'] ?? '')]);
        if ($changes) {
            $audit->log('setting.appearance', 'เปลี่ยนสีของระบบ', $changes);
        }

        return Ui::done('บันทึกสีของระบบแล้ว');
    }
}
