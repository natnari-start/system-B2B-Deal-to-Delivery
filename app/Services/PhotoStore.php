<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** วาดรูปใหม่ทุกรูปก่อนเก็บ พิกัด GPS ข้อมูลกล้อง และโค้ดแฝงจึงไม่ติดมา */
class PhotoStore
{
    private const PIXELS = 20_000_000;

    /** วาดรูปใหม่ ไม่มีข้อมูลกล้องหรือโค้ดแฝงติดมา */
    public function redraw(string $bytes, int $max, string $field): string
    {
        return $this->jpeg($this->open($bytes, $field), $max);
    }

    /** รูปใหญ่กับรูปย่อ @return array{0: string, 1: string} */
    public function write(string $bytes, string $folder, string $field): array
    {
        $img = $this->open($bytes, $field);
        $name = $folder.'/'.now()->format('Ym').'/'.Str::random(32);
        $out = [];
        foreach (['' => 1600, '-s' => 640] as $suffix => $max) {
            $out[] = $p = $name.$suffix.'.jpg';
            Storage::disk('public')->put($p, $this->jpeg($img, $max));
        }

        return $out;
    }

    private function open(string $bytes, string $field): \GdImage
    {
        $bad = fn (string $m) => ValidationException::withMessages([$field => $m]);
        $size = @getimagesizefromstring($bytes) ?: throw $bad('เปิดรูปนี้ไม่ได้ ลองบันทึกเป็น JPG แล้วเลือกใหม่');
        if ($size[0] * $size[1] > self::PIXELS) {
            throw $bad('รูปละเอียดเกินไป ลดขนาดให้ด้านยาวไม่เกิน 4000 จุด');
        }
        $img = @imagecreatefromstring($bytes) ?: throw $bad('เปิดรูปนี้ไม่ได้ ลองบันทึกเป็น JPG แล้วเลือกใหม่');
        return $this->upright($img, $bytes, $size['mime'] ?? '');
    }

    private function jpeg(\GdImage $img, int $max): string
    {
        [$w, $h] = [imagesx($img), imagesy($img)];
        $k = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $k)), max(1, (int) round($h * $k))];
        $new = imagecreatetruecolor($nw, $nh);
        imagefill($new, 0, 0, imagecolorallocate($new, 255, 255, 255));
        imagecopyresampled($new, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($new, true);
        ob_start();
        imagejpeg($new, null, 82);

        return (string) ob_get_clean();
    }

    /** มือถือบางรุ่นเก็บรูปตะแคงแล้วบอกทิศไว้ใน EXIF ต้องหมุนก่อนทิ้ง EXIF */
    private function upright(\GdImage $img, string $bytes, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $img;
        }
        $f = fopen('php://memory', 'r+');
        fwrite($f, $bytes);
        rewind($f);
        $o = (int) ((@exif_read_data($f) ?: [])['Orientation'] ?? 1);
        fclose($f);
        $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;

        return $deg ? (imagerotate($img, $deg, 0) ?: $img) : $img;
    }
}
