<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\PhotoStore;
use App\Services\SettingService;
use App\Support\Artwork;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ImagesController extends Controller
{
    public function edit(): View
    {
        return view('settings.images');
    }

    public function update(Request $request, SettingService $settings, Audit $audit, PhotoStore $photos)
    {
        $rules = $names = [];
        foreach (Artwork::SLOTS as $k => $s) {
            $rules += [$k => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'], 'reset_'.$k => ['nullable', 'boolean']];
            $names[$k] = 'รูป'.$s[0];
        }
        $request->validate($rules, ['image' => ':attribute ต้องเป็น JPG PNG หรือ WebP', 'mimes' => ':attribute ต้องเป็น JPG PNG หรือ WebP', 'max' => ':attribute ต้องไม่เกิน 8 MB'], $names);
        $disk = Storage::disk('public');
        // เปิดรูปให้ครบก่อน รูปไหนเสียจะไม่มีอะไรเปลี่ยน
        $new = [];
        foreach (Artwork::SLOTS as $k => $s) {
            if ($request->hasFile($k)) {
                $new[$k] = $photos->redraw((string) file_get_contents($request->file($k)->getRealPath()), $s[3], $k);
            }
        }
        $done = [];
        foreach (Artwork::SLOTS as $k => $s) {
            $old = setting('artwork.'.$k);
            $to = $old;
            if (isset($new[$k])) {
                $to = 'org/'.Str::random(32).'.jpg';
                $disk->put($to, $new[$k]);
            } elseif ($request->boolean('reset_'.$k)) {
                $to = null;
            }
            if ($to !== $old) {
                $settings->setMany(['artwork.'.$k => $to]);
                $old && $disk->delete($old);
                $done[] = $s[0];
            }
        }
        if ($done) {
            $audit->log('setting.images', 'เปลี่ยนรูป'.implode(' และ', $done));
        }

        return Ui::done($done ? 'บันทึกรูปภาพแล้ว' : 'ไม่มีรูปที่เปลี่ยน');
    }
}
