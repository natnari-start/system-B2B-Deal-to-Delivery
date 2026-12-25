<?php

/*
|--------------------------------------------------------------------------
| DealOne : ตรวจเครื่องก่อนบูต Laravel (ตัวติดตั้งแบบ WordPress)
|--------------------------------------------------------------------------
| ไฟล์นี้ทำงานก่อน vendor/autoload.php จึงเขียนด้วย PHP ธรรมดา
| (ไม่ใช้ syntax ใหม่) เพื่อให้แสดงข้อความภาษาไทยได้แม้ PHP บนโฮสต์เก่ากว่าที่ระบบต้องการ
|
| 1. PHP ต่ำกว่าที่ vendor ต้องการ / ไม่มี vendor / ขาด extension หลัก  > หน้าแจ้งวิธีแก้
| 2. ยังไม่มี .env และยังไม่เคยติดตั้ง > สร้าง .env พร้อม APP_KEY ให้เอง แล้วไปหน้า /install
| 3. ติดตั้งไว้แล้วแต่ .env หาย > ไม่สร้างใหม่ (จะทำให้รหัสลับเปลี่ยน) แจ้งให้กู้คืนไฟล์
| 4. เปิดผ่าน .htaccess ชั้นบน (public_html หรือโฟลเดอร์ย่อย) > ปรับ SCRIPT_NAME ให้ Laravel หา path ถูก
*/

if (! function_exists('dealone_preboot_fail')) {
    function dealone_preboot_fail($title, $lines)
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            fwrite(STDERR, "DealOne: $title\n - ".implode("\n - ", array_map('strip_tags', $lines))."\n");
            exit(1);
        }
        if (! headers_sent()) {
            header('HTTP/1.1 503 Service Unavailable');
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
        }
        $items = '';
        foreach ($lines as $l) {
            $items .= '<li>'.$l.'</li>';
        }
        echo '<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>ติดตั้ง DealOne</title><style>'
            .'body{margin:0;font-family:Sarabun,"Noto Sans Thai",Tahoma,sans-serif;background:#f4f5f7;color:#1f2937;display:grid;place-items:center;min-height:100vh;padding:16px;box-sizing:border-box}'
            .'.c{background:#fff;border-radius:20px;box-shadow:0 10px 30px rgba(16,24,40,.10);padding:28px 30px;max-width:620px;width:100%}'
            .'.i{width:52px;height:52px;border-radius:16px;background:#e9f1fd;color:#1F6FEB;display:grid;place-items:center;font-size:28px;font-weight:700;margin-bottom:12px}'
            .'h1{font-size:1.35rem;margin:0 0 .6rem}li{margin:.45rem 0;line-height:1.6}code{background:#f3f4f6;border-radius:6px;padding:.1rem .35rem;font-size:.9em}'
            .'.f{margin-top:18px;color:#6b7280;font-size:.85rem}</style></head><body><div class="c"><div class="i">!</div>'
            .'<h1>'.$title.'</h1><ul>'.$items.'</ul><div class="f">แก้แล้วกดรีเฟรชหน้านี้</div></div></body></html>';
        exit;
    }
}

$dealoneBase = dirname(__DIR__);

/* ---------- 1) PHP / vendor / extension หลัก ---------- */
$dealoneNeed = 80300;
$dealoneCheck = $dealoneBase.'/vendor/composer/platform_check.php';
if (is_file($dealoneCheck) && preg_match('/PHP_VERSION_ID >= (\d+)/', (string) file_get_contents($dealoneCheck), $dealoneM)) {
    $dealoneNeed = (int) $dealoneM[1];
}
if (PHP_VERSION_ID < $dealoneNeed) {
    $dealoneNeedText = intval($dealoneNeed / 10000).'.'.intval(($dealoneNeed % 10000) / 100).'.'.($dealoneNeed % 100);
    dealone_preboot_fail('เวอร์ชัน PHP บนโฮสต์ต่ำเกินไป', array(
        'ระบบต้องการ PHP <b>'.$dealoneNeedText.'</b> ขึ้นไป ตอนนี้โฮสต์ใช้ <b>'.PHP_VERSION.'</b>',
        'cPanel: เมนู <b>Select PHP Version</b> หรือ <b>MultiPHP Manager</b> แล้วเลือกเวอร์ชันใหม่ให้โดเมนนี้',
        'DirectAdmin: เมนู <b>PHP Version Selector</b>',
        'หาไม่เจอ ให้แจ้งผู้ให้บริการโฮสต์เปลี่ยน PHP ให้',
    ));
}
if (! is_file($dealoneBase.'/vendor/autoload.php')) {
    dealone_preboot_fail('อัปโหลดไฟล์ไม่ครบ', array(
        'ไม่พบโฟลเดอร์ <code>vendor</code> ซึ่งอยู่ในไฟล์ zip สำหรับติดตั้ง',
        'อัปโหลด zip ใหม่แล้วแตกไฟล์อีกครั้ง (อย่าแตกไฟล์บนเครื่องแล้วอัปทีละไฟล์ เพราะมักขาดหาย)',
    ));
}
$dealoneMissing = array();
foreach (array('mbstring', 'openssl', 'pdo', 'tokenizer', 'ctype', 'json', 'fileinfo') as $dealoneExt) {
    if (! extension_loaded($dealoneExt)) {
        $dealoneMissing[] = $dealoneExt;
    }
}
if ($dealoneMissing) {
    dealone_preboot_fail('PHP บนโฮสต์ยังขาด extension ที่จำเป็น', array(
        'ต้องเปิด: <code>'.implode('</code> <code>', $dealoneMissing).'</code>',
        'cPanel: <b>Select PHP Version</b> แท็บ Extensions แล้วติ๊กให้ครบ',
    ));
}

/* ---------- 2) โฟลเดอร์ที่ต้องเขียนได้ (zip บางตัวไม่เก็บโฟลเดอร์ว่าง) ---------- */
foreach (array('storage/app/public', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache') as $dealoneDir) {
    $dealoneDir = $dealoneBase.'/'.$dealoneDir;
    if (! is_dir($dealoneDir)) {
        @mkdir($dealoneDir, 0775, true);
    }
}
foreach (array('storage', 'storage/framework/sessions', 'storage/framework/views', 'bootstrap/cache') as $dealoneDir) {
    if (! is_writable($dealoneBase.'/'.$dealoneDir)) {
        dealone_preboot_fail('ระบบเขียนไฟล์ลงโฟลเดอร์ไม่ได้', array(
            'โฟลเดอร์ <code>'.$dealoneDir.'</code> ต้องเขียนได้',
            'ใน File Manager คลิกขวาที่โฟลเดอร์ <code>storage</code> และ <code>bootstrap/cache</code> > Change Permissions > <b>755</b> (ถ้ายังไม่ได้ใช้ <b>775</b>) ติ๊ก Recurse into subdirectories',
        ));
    }
}

/* ---------- 3) .env ---------- */
$dealoneEnv = $dealoneBase.'/.env';
$dealoneLock = $dealoneBase.'/storage/installed';
if (! is_file($dealoneEnv)) {
    if (is_file($dealoneLock)) {
        dealone_preboot_fail('ไม่พบไฟล์ตั้งค่า .env', array(
            'ระบบนี้ติดตั้งไว้แล้ว แต่ไฟล์ <code>.env</code> หายไป (มักเกิดจากอัปโหลดไฟล์ชุดใหม่ทับแล้วลบของเดิม)',
            'กู้คืนไฟล์ <code>.env</code> จากไฟล์สำรองของโฮสต์ หรือจากเครื่องที่เคยดาวน์โหลดไว้ แล้ววางไว้ที่โฟลเดอร์บนสุดของระบบ',
            'ห้ามติดตั้งใหม่ทับ เพราะรหัสลับในไฟล์นี้ใช้ถอดข้อมูลที่บันทึกไว้',
        ));
    }
    if (! is_writable($dealoneBase)) {
        dealone_preboot_fail('สร้างไฟล์ตั้งค่า .env ไม่ได้', array(
            'โฟลเดอร์ <code>'.htmlspecialchars($dealoneBase).'</code> ต้องเขียนได้ (Permissions 755)',
            'หรือคัดลอก <code>.env.example</code> เป็น <code>.env</code> เองใน File Manager แล้วรีเฟรช',
        ));
    }
    $dealoneTpl = is_file($dealoneBase.'/.env.example') ? (string) file_get_contents($dealoneBase.'/.env.example') : "APP_NAME=DealOne\nAPP_KEY=\n";
    $dealoneScheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
    $dealonePath = isset($_SERVER['SCRIPT_NAME']) ? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') : '';
    if (substr($dealonePath, -7) === '/public') {
        $dealonePath = substr($dealonePath, 0, -7);
    }
    $dealoneSet = array(
        'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'APP_URL' => isset($_SERVER['HTTP_HOST']) ? $dealoneScheme.'://'.$_SERVER['HTTP_HOST'].$dealonePath : 'http://localhost',
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        // ก่อนติดตั้งยังไม่มีฐานข้อมูล ใช้ไฟล์ไปก่อน ตัวติดตั้งเปลี่ยนกลับเป็น database ตอนจบ
        'SESSION_DRIVER' => 'file',
        'CACHE_STORE' => 'file',
        'QUEUE_CONNECTION' => 'sync',
        // เปิดตัวติดตั้งได้เฉพาะ .env ที่สร้างตรงนี้
        'DEALONE_INSTALL_PENDING' => 'true',
    );
    foreach ($dealoneSet as $dealoneK => $dealoneV) {
        if (preg_match('/^'.$dealoneK.'=.*$/m', $dealoneTpl)) {
            $dealoneTpl = preg_replace('/^'.$dealoneK.'=.*$/m', $dealoneK.'='.str_replace('$', '\\$', $dealoneV), $dealoneTpl);
        } else {
            $dealoneTpl = rtrim($dealoneTpl)."\n".$dealoneK.'='.$dealoneV."\n";
        }
    }
    if (@file_put_contents($dealoneEnv, $dealoneTpl, LOCK_EX) === false) {
        dealone_preboot_fail('สร้างไฟล์ตั้งค่า .env ไม่ได้', array('ตรวจสิทธิ์การเขียนของโฟลเดอร์ระบบ (755)'));
    }
    // ล้าง config ที่ cache ไว้จากเครื่องอื่น
    @unlink($dealoneBase.'/bootstrap/cache/config.php');
}

/* ---------- 3.5) อัปโหลดชุดใหม่ทับ: config และ route ที่จำไว้เป็นของรุ่นเก่า ต้องลบก่อนบูต ---------- */
if (is_file($dealoneLock)) {
    $dealoneLockData = json_decode((string) @file_get_contents($dealoneLock), true);
    $dealoneCfg = (string) @file_get_contents($dealoneBase.'/config/dealone.php');
    if (preg_match("/'version'\s*=>\s*'([^']+)'/", $dealoneCfg, $dealoneM) && (! is_array($dealoneLockData) || ! isset($dealoneLockData['version']) || $dealoneLockData['version'] !== $dealoneM[1])) {
        foreach (array_merge(array($dealoneBase.'/bootstrap/cache/config.php'), (array) glob($dealoneBase.'/bootstrap/cache/routes-*.php')) as $dealoneF) {
            if ($dealoneF && is_file($dealoneF)) {
                @unlink($dealoneF);
            }
        }
    }
}

/* ---------- 4) เปิดผ่าน .htaccess ชั้นบน: /sub/login > SCRIPT_NAME /sub/index.php ---------- */
if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI']) && substr($_SERVER['SCRIPT_NAME'], -17) === '/public/index.php') {
    $dealoneDirName = substr($_SERVER['SCRIPT_NAME'], 0, -10); // .../public
    if (strpos($_SERVER['REQUEST_URI'], $dealoneDirName.'/') !== 0 && $_SERVER['REQUEST_URI'] !== $dealoneDirName) {
        $_SERVER['SCRIPT_NAME'] = substr($_SERVER['SCRIPT_NAME'], 0, -17).'/index.php';
        $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    }
}

unset($dealoneBase, $dealoneNeed, $dealoneCheck, $dealoneM, $dealoneMissing, $dealoneExt, $dealoneDir, $dealoneEnv, $dealoneLock, $dealoneTpl, $dealoneScheme, $dealonePath, $dealoneSet, $dealoneK, $dealoneV, $dealoneDirName, $dealoneNeedText, $dealoneLockData, $dealoneCfg, $dealoneF);
