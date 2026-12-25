<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use App\Support\Installer;
use App\Support\Settings;
use Database\Seeders\BaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * ตัวติดตั้งแบบ WordPress: ตรวจเครื่อง > ฐานข้อมูล > องค์กรและบัญชี > ติดตั้ง > เสร็จ
 * ทำงานได้ก่อนมีฐานข้อมูล (session / cache เป็นไฟล์ที่ preboot ตั้งไว้)
 */
class InstallController extends Controller
{
    protected ?string $doneUrl = null;

    /** ขั้นตอนหลังบันทึกฐานข้อมูล ทำได้เฉพาะเบราว์เซอร์ที่เริ่มติดตั้ง */
    protected function owns(Request $request): bool
    {
        return Installer::ownsInstall($request->session()->get('install.token'));
    }

    public const STEPS = [
        'prepare' => 'บันทึกไฟล์ตั้งค่าระบบ',
        'migrate' => 'สร้างตารางในฐานข้อมูล',
        'seed'    => 'ใส่บทบาทและค่าเริ่มต้น',
        'owner'   => 'สร้างบัญชีเจ้าของระบบ',
        'storage' => 'เตรียมโฟลเดอร์รูปภาพ',
        'finish'  => 'ปิดตัวติดตั้งและเปิดใช้ระบบ',
    ];

    public function index()
    {
        return view('install.requirements', ['groups' => Installer::requirements(), 'ok' => Installer::requirementsOk(), 'step' => 1]);
    }

    public function database(Request $request)
    {
        if (! Installer::requirementsOk()) {
            return redirect()->route('install.index');
        }
        $db = $request->session()->get('install.db', []);
        $mysql = config('database.default') === 'mysql';
        $cfg = [
            'driver'   => $db['driver'] ?? ($mysql ? 'mysql' : 'sqlite'),
            'host'     => $db['host'] ?? ($mysql && config('database.connections.mysql.host') !== '127.0.0.1' ? config('database.connections.mysql.host') : 'localhost'),
            'port'     => $db['port'] ?? ($mysql ? config('database.connections.mysql.port', 3306) : 3306),
            'database' => $db['database'] ?? ($mysql && config('database.connections.mysql.database') !== 'dealone' ? config('database.connections.mysql.database') : ''),
            'username' => $db['username'] ?? ($mysql && config('database.connections.mysql.username') !== 'root' ? config('database.connections.mysql.username') : ''),
        ];

        return view('install.database', ['cfg' => $cfg, 'step' => 2, 'sqliteOk' => extension_loaded('pdo_sqlite'), 'mysqlOk' => extension_loaded('pdo_mysql')]);
    }

    protected function dbInput(Request $request): array
    {
        $data = $request->validate([
            'driver'   => ['required', Rule::in(['mysql', 'sqlite'])],
            'host'     => ['exclude_unless:driver,mysql', 'required', 'string', 'max:190'],
            'port'     => ['exclude_unless:driver,mysql', 'nullable', 'integer', 'min:1', 'max:65535'],
            'database' => ['exclude_unless:driver,mysql', 'required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_\-$]+$/'],
            'username' => ['exclude_unless:driver,mysql', 'required', 'string', 'max:80'],
            'password' => ['exclude_unless:driver,mysql', 'nullable', 'string', 'max:190'],
        ], ['database.regex' => 'ชื่อฐานข้อมูลใช้ได้เฉพาะ a-z 0-9 และ _'], ['host' => 'Host', 'database' => 'ชื่อฐานข้อมูล', 'username' => 'ชื่อผู้ใช้ฐานข้อมูล']);
        $data['port'] = (int) ($data['port'] ?? 3306) ?: 3306;
        $data += ['host' => null, 'database' => null, 'username' => null, 'password' => null];

        return $data;
    }

    public function testDatabase(Request $request)
    {
        return response()->json(Installer::testDatabase($this->dbInput($request)));
    }

    public function saveDatabase(Request $request)
    {
        $c = $this->dbInput($request);
        $marker = Installer::marker();
        if ($marker && ! $this->owns($request) && $marker['age'] < 7200) {
            return back()->withInput($request->except('password'))->withErrors(['database' => 'มีการติดตั้งค้างอยู่จากเบราว์เซอร์อื่น ถ้าเป็นคุณเอง ให้ทำต่อในเบราว์เซอร์เดิม หรือลบไฟล์ storage/installing แล้วเริ่มใหม่ (หมดอายุเองใน 2 ชั่วโมง)']);
        }
        $t = Installer::testDatabase($c);
        if (! $t['ok']) {
            return back()->withInput($request->except('password'))->withErrors(['database' => $t['message']]);
        }

        Installer::setEnv($c['driver'] === 'sqlite'
            ? ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => Installer::sqlitePath()]
            : ['DB_CONNECTION' => 'mysql', 'DB_HOST' => $c['host'], 'DB_PORT' => $c['port'], 'DB_DATABASE' => $c['database'], 'DB_USERNAME' => $c['username'], 'DB_PASSWORD' => (string) ($c['password'] ?? '')]);
        $token = $this->owns($request) ? $request->session()->get('install.token') : \Illuminate\Support\Str::random(40);
        Installer::writeMarker($token);
        $request->session()->put('install.token', $token);

        $request->session()->put('install.db', array_merge(\Illuminate\Support\Arr::except($c, ['password']), ['server' => $t['server'], 'existing' => $t['existing']]));

        return redirect()->route('install.org');
    }

    public function org(Request $request)
    {
        $db = $request->session()->get('install.db');
        if (! $db || ! $this->owns($request)) {
            return redirect()->route('install.database');
        }

        return view('install.org', ['db' => $db, 'step' => 3, 'appUrl' => $this->detectUrl($request), 'org' => $request->session()->get('install.org', [])]);
    }

    public function saveOrg(Request $request)
    {
        $db = $request->session()->get('install.db');
        if (! $db || ! $this->owns($request)) {
            return redirect()->route('install.database');
        }
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $modes = $db['existing'] ? ['keep', 'wipe'] : ['new'];
        $data = $request->validate([
            'mode'        => ['required', Rule::in($modes)],
            'confirm'     => ['required_if:mode,wipe', 'nullable', Rule::in(['ลบทั้งหมด'])],
            'app_url'     => ['required', 'url', 'max:190'],
            'org_name'   => ['required_unless:mode,keep', 'nullable', 'string', 'max:120'],
            'space_name' => ['required_unless:mode,keep', 'nullable', 'string', 'max:120'],
            'owner_name'  => ['required_unless:mode,keep', 'nullable', 'string', 'max:100'],
            'email'       => ['required_unless:mode,keep', 'nullable', 'email', 'max:120', Rule::notIn($request->boolean('demo') ? DemoSeeder::emails() : [])],
            'phone'       => ['nullable', 'regex:/^0\d{8,9}$/'],
            'password'    => ['required_unless:mode,keep', 'nullable', 'string', 'min:8', 'max:100', 'confirmed'],
            'demo'        => ['nullable', 'boolean'],
        ], [
            'confirm.required_if' => 'พิมพ์คำว่า ลบทั้งหมด เพื่อยืนยัน', 'confirm.in' => 'พิมพ์คำว่า ลบทั้งหมด ให้ตรง',
            'phone.regex' => 'เบอร์โทรเป็นตัวเลข 9-10 หลัก ขึ้นต้นด้วย 0',
            'email.not_in' => 'อีเมลนี้ใช้กับบัญชีตัวอย่าง ใช้อีเมลอื่น',
            'password.confirmed' => 'ยืนยันรหัสผ่านไม่ตรงกัน', 'password.min' => 'รหัสผ่านอย่างน้อย 8 ตัว',
        ], ['app_url' => 'ที่อยู่เว็บ', 'org_name' => 'ชื่อองค์กร', 'space_name' => 'ชื่อพื้นที่ทำงาน', 'owner_name' => 'ชื่อเจ้าของระบบ', 'email' => 'อีเมล', 'password' => 'รหัสผ่าน', 'confirm' => 'คำยืนยัน']);

        $request->session()->put('install.org', [
            'mode' => $data['mode'], 'app_url' => rtrim($data['app_url'], '/'), 'demo' => $request->boolean('demo') && $data['mode'] !== 'keep',
            'org_name' => $data['org_name'] ?? null, 'space_name' => $data['space_name'] ?? null, 'owner_name' => $data['owner_name'] ?? null,
            'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
            'password_hash' => ! empty($data['password']) ? Hash::make($data['password']) : null,
            // บัญชีตัวอย่างใช้รหัสสุ่มของระบบนี้ ไม่ใช้รหัสที่คนอื่นเดาได้
            'demo_password' => $request->boolean('demo') ? 'demo-'.random_int(100000, 999999) : null,
        ]);
        $request->session()->forget('install.seeded');

        return redirect()->route('install.run');
    }

    public function run(Request $request)
    {
        if (! $request->session()->has('install.org') || ! $this->owns($request)) {
            return redirect()->route('install.org');
        }
        $org = $request->session()->get('install.org');
        $steps = self::STEPS;
        if ($org['mode'] === 'keep') {
            $steps['seed'] = 'ใช้ข้อมูลเดิม (ข้าม)';
            $steps['owner'] = 'ใช้บัญชีเดิม (ข้าม)';
        } elseif ($org['demo']) {
            $steps['seed'] = 'ใส่ข้อมูลตัวอย่าง (2 พื้นที่ทำงาน สมาชิก 5 คน)';
        }

        return view('install.run', ['steps' => $steps, 'step' => 4, 'org' => $org, 'db' => $request->session()->get('install.db')]);
    }

    public function runStep(Request $request, string $step)
    {
        abort_unless(isset(self::STEPS[$step]), 404);
        $org = $request->session()->get('install.org');
        if (! $org || ! $this->owns($request)) {
            return response()->json(['ok' => false, 'message' => 'ข้อมูลการติดตั้งหมดอายุ กรุณาเริ่มขั้นตอนฐานข้อมูลใหม่', 'restart' => route('install.database')], 419);
        }
        function_exists('set_time_limit') && @set_time_limit(300); // โฮสต์ที่ปิดฟังก์ชันนี้ PHP 8 จะหยุดทำงานถ้าเรียกตรง ๆ
        function_exists('ini_set') && @ini_set('memory_limit', '512M');
        @touch(Installer::markerPath()); // ยืดอายุการจองการติดตั้ง

        try {
            $message = $this->{'step'.ucfirst($step)}($request, $org);
        } catch (\Throwable $e) {
            report($e);

            // รายละเอียดเต็ม (SQL, path) อยู่ใน log เท่านั้น
            return response()->json(['ok' => false, 'message' => match (true) {
                $e instanceof QueryException && $e->getPrevious() instanceof \PDOException => Installer::dbError($e->getPrevious()),
                $e instanceof \PDOException => Installer::dbError($e),
                default => 'ทำขั้นตอนนี้ไม่สำเร็จ กดลองอีกครั้ง ถ้ายังไม่ผ่านให้ส่งไฟล์ storage/logs/laravel.log ให้ผู้ดูแลระบบ',
            }], 500);
        }

        return response()->json(['ok' => true, 'message' => $message] + ($step === 'finish' ? ['redirect' => $this->doneUrl] : []));
    }

    protected function stepPrepare(Request $request, array $org): string
    {
        Installer::setEnv([
            'APP_URL' => $org['app_url'], 'APP_ENV' => 'production', 'APP_DEBUG' => false,
        ]);
        @touch(Installer::markerPath());

        return 'บันทึกที่อยู่เว็บ '.$org['app_url'];
    }

    protected function stepMigrate(Request $request, array $org): string
    {
        DB::connection()->getPdo();
        $fresh = $org['mode'] === 'wipe';
        Artisan::call($fresh ? 'migrate:fresh' : 'migrate', ['--force' => true]);
        $n = count(Schema::getTableListing(Schema::getCurrentSchemaListing()));

        return ($fresh ? 'ลบข้อมูลเดิมแล้วสร้างตารางใหม่ ' : 'ตารางพร้อมใช้ ').$n.' ตาราง';
    }

    protected function stepSeed(Request $request, array $org): string
    {
        if ($org['mode'] === 'keep') {
            return 'ใช้ข้อมูลเดิมในฐานข้อมูล';
        }
        // ลองซ้ำหลังพลาดกลางทาง: ล้างก่อนกันข้อมูลซ้ำ
        if ($request->session()->get('install.seeded')) {
            Artisan::call('migrate:fresh', ['--force' => true]);
        }
        $request->session()->put('install.seeded', true);
        $request->session()->save();

        config(['dealone.demo_password' => $org['demo_password']]);
        Artisan::call('db:seed', ['--class' => $org['demo'] ? DemoSeeder::class : BaseSeeder::class, '--force' => true]);

        return $org['demo'] ? 'ใส่ข้อมูลตัวอย่างแล้ว' : 'ตั้งบทบาท 4 แบบ และพื้นที่ทำงานแรก';
    }

    protected function stepOwner(Request $request, array $org): string
    {
        if ($org['mode'] === 'keep') {
            return 'ใช้บัญชีเดิม';
        }
        $owner = User::where('is_owner', true)->orderBy('id')->first() ?? new User;
        // รหัสผ่านเป็น hash อยู่แล้ว cast 'hashed' ไม่ทำซ้ำ
        $owner->forceFill([
            'is_owner' => true, 'name' => $org['owner_name'], 'email' => $org['email'], 'phone' => $org['phone'],
            'password' => $org['password_hash'], 'is_active' => true, 'must_change_password' => false,
        ])->save();
        Workspace::query()->orderBy('id')->first()?->update(['name' => $org['space_name']]);
        Settings::put(['org.name' => $org['org_name']]);

        return 'บัญชี '.$org['email'];
    }

    protected function stepStorage(Request $request, array $org): string
    {
        foreach ([storage_path('app/public'), storage_path('app/private'), storage_path('app/backups')] as $d) {
            if (! is_dir($d)) {
                @mkdir($d, 0775, true);
            }
        }
        $link = public_path('storage');
        if (is_link($link) && ! is_dir($link)) {
            @unlink($link); // ทางลัดเสียจากเครื่องอื่น
        }
        if (! file_exists($link)) {
            if (function_exists('symlink') && @symlink('../storage/app/public', $link)) {
                return 'สร้างทางลัด public/storage แล้ว';
            }

            return 'โฮสต์ไม่อนุญาตทางลัด ใช้ทางสำรอง (ระบบส่งไฟล์รูปให้เอง)';
        }

        return 'มีโฟลเดอร์รูปภาพพร้อมแล้ว';
    }

    protected function stepFinish(Request $request, array $org): string
    {
        // กลับไปใช้ฐานข้อมูลเก็บ session / cache / คิว ตามปกติ
        Installer::setEnv(['SESSION_DRIVER' => 'database', 'CACHE_STORE' => 'database', 'QUEUE_CONNECTION' => 'database', 'DEALONE_INSTALL_PENDING' => false]);
        foreach (['view:clear', 'config:clear', 'route:clear', 'cache:clear'] as $cmd) {
            try {
                Artisan::call($cmd);
            } catch (\Throwable) {
            }
        }
        Settings::flush();
        $login = $org['mode'] === 'keep' ? (User::query()->where('is_owner', true)->where('is_active', true)->orderBy('id')->value('email') ?? '') : $org['email'];
        // หน้าสรุปเปิดได้เฉพาะลิงก์นี้ (มีอีเมลเจ้าของและ path บนเซิร์ฟเวอร์)
        $done = \Illuminate\Support\Str::random(32);
        Installer::writeLock(Installer::codeVersion(), ['login' => $login, 'demo' => (bool) $org['demo'], 'demo_password' => $org['demo_password'],
            'database' => $request->session()->get('install.db.server'), 'done_token' => hash('sha256', $done)]);
        $request->session()->forget(['install.org', 'install.db', 'install.seeded', 'install.token']);
        $this->doneUrl = route('install.done', ['t' => $done]);

        return 'ติดตั้งเสร็จ';
    }

    public function done(Request $request)
    {
        if (! Installer::isInstalled()) {
            return redirect()->route('install.index');
        }
        $lock = Installer::lock();
        $ok = ! empty($lock['done_token']) && hash_equals($lock['done_token'], hash('sha256', (string) $request->query('t')));
        if (! $ok || now()->diffInHours(\Illuminate\Support\Carbon::parse($lock['installed_at'] ?? now()), true) > 3) {
            return redirect()->route('login');
        }

        return view('install.done', ['lock' => $lock, 'step' => 5, 'cron' => 'php '.base_path('artisan').' schedule:run >> /dev/null 2>&1']);
    }

    protected function detectUrl(Request $request): string
    {
        $env = (string) config('app.url');
        $req = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/');

        return $req ?: $env;
    }
}
