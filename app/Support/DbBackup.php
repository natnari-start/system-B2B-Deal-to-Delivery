<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * สำรองฐานข้อมูลเป็นไฟล์ .sql.gz ด้วย PHP ล้วน (shared hosting ไม่มี mysqldump)
 * MySQL / MariaDB: นำเข้าคืนได้ทาง phpMyAdmin > Import
 * SQLite: นำเข้าคืนด้วย sqlite3 หรือใช้ไฟล์ database.sqlite ที่สำรองคู่กันได้เลย
 */
class DbBackup
{
    public const KEEP = 10;

    /** บรรทัดสุดท้ายของไฟล์สำรองที่เขียนครบ (เป็น comment ของ SQL นำเข้าได้ตามปกติ) */
    public const MARKER = '-- backup complete';

    public static function dir(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
            @file_put_contents($dir.'/.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }

        return $dir;
    }

    /** @return array<int, array{name:string, size:int, time:int}> */
    public static function list(): array
    {
        $out = [];
        foreach (glob(static::dir().'/dealone-*.sql.gz') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($out, fn ($a, $b) => $b['time'] <=> $a['time']);

        return $out;
    }

    public static function path(string $name): ?string
    {
        if (! preg_match('/^dealone-[0-9A-Za-z._-]+\.sql\.gz$/', $name)) {
            return null;
        }
        $f = static::dir().'/'.$name;

        return is_file($f) ? $f : null;
    }

    /** สร้างไฟล์สำรอง คืนชื่อไฟล์ */
    public static function create(string $tag = 'manual'): string
    {
        function_exists('set_time_limit') && @set_time_limit(300); // โฮสต์ที่ปิดฟังก์ชันนี้ PHP 8 จะหยุดทำงานถ้าเรียกตรง ๆ
        $conn = DB::connection();
        $driver = $conn->getDriverName();
        $pdo = $conn->getPdo();
        // ไฟล์ .part ที่ค้างจากครั้งที่ล้มกลางทาง
        foreach (glob(static::dir().'/*.part') ?: [] as $stale) {
            if (filemtime($stale) < time() - 3600) {
                @unlink($stale);
            }
        }
        // ส่วนสุ่มท้ายชื่อ: เดาชื่อไฟล์ไม่ได้ แม้โฮสต์ไม่อ่าน .htaccess ในโฟลเดอร์นี้
        $name = 'dealone-'.now()->format('Ymd-His').'-'.preg_replace('/[^a-z0-9]+/i', '', $tag).'-'.bin2hex(random_bytes(4)).'.sql.gz';
        $path = static::dir().'/'.$name;
        $gz = @gzopen($path.'.part', 'wb6');
        if (! $gz) {
            throw new BackupFailed('สร้างไฟล์สำรองไม่ได้ ตรวจสิทธิ์เขียนโฟลเดอร์ storage');
        }
        // เขียนทุกครั้งต้องครบ พื้นที่เต็มกลางทาง = ล้มทันที ไม่ปล่อยไฟล์ขาดออกไป
        $w = function (string $s) use ($gz, $path): void {
            if ($s !== '' && @gzwrite($gz, $s) !== strlen($s)) {
                @gzclose($gz);
                @unlink($path.'.part');
                throw new BackupFailed('เขียนไฟล์สำรองไม่ครบ พื้นที่บนโฮสต์อาจเต็ม ลบไฟล์ที่ไม่ใช้แล้วลองใหม่');
            }
        };
        $q = $driver === 'mysql' || $driver === 'mariadb' ? fn ($n) => '`'.str_replace('`', '``', $n).'`' : fn ($n) => '"'.str_replace('"', '""', $n).'"';

        $w('-- DealOne backup '.now()->toDateTimeString().' | version '.Installer::installedVersion().' | '.$driver."\n");
        if ($driver === 'mysql' || $driver === 'mariadb') {
            $w("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
            $tables = [];
            foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(\PDO::FETCH_NUM) as $r) {
                if (($r[1] ?? '') === 'BASE TABLE') {
                    $tables[] = $r[0];
                }
            }
        } else {
            $w("PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n\n");
            $tables = $pdo->query("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name")->fetchAll(\PDO::FETCH_COLUMN);
        }

        foreach ($tables as $t) {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $create = $pdo->query('SHOW CREATE TABLE '.$q($t))->fetch(\PDO::FETCH_NUM)[1];
            } else {
                $st = $pdo->prepare("select sql from sqlite_master where type = 'table' and name = ?");
                $st->execute([$t]);
                $create = $st->fetchColumn();
            }
            $w('DROP TABLE IF EXISTS '.$q($t).";\n".$create.";\n");

            // ข้อมูลทีละ 500 แถว เรียงตาม id ถ้ามี
            $cols = $conn->getSchemaBuilder()->getColumnListing($t);
            $order = in_array('id', $cols, true) ? ' ORDER BY '.$q('id') : '';
            $offset = 0;
            do {
                $rows = $pdo->query('SELECT * FROM '.$q($t).$order.' LIMIT 500 OFFSET '.$offset)->fetchAll(\PDO::FETCH_ASSOC);
                if ($rows) {
                    $head = 'INSERT INTO '.$q($t).' ('.implode(',', array_map($q, array_keys($rows[0]))).') VALUES'."\n";
                    $vals = [];
                    foreach ($rows as $r) {
                        $vals[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)), $r)).')';
                    }
                    $w($head.implode(",\n", $vals).";\n");
                }
                $offset += 500;
            } while (count($rows) === 500);
            $w("\n");
        }

        $w($driver === 'mysql' || $driver === 'mariadb' ? "SET FOREIGN_KEY_CHECKS=1;\n" : "COMMIT;\nPRAGMA foreign_keys=ON;\n");
        $w(static::MARKER."\n");
        $closed = @gzclose($gz);
        if (! $closed || ! static::verify($path.'.part')) {
            @unlink($path.'.part');
            throw new BackupFailed('ไฟล์สำรองไม่สมบูรณ์ พื้นที่บนโฮสต์อาจเต็ม ลบไฟล์ที่ไม่ใช้แล้วลองใหม่');
        }
        if (! @rename($path.'.part', $path)) {
            @unlink($path.'.part');
            throw new BackupFailed('บันทึกไฟล์สำรองไม่ได้ ตรวจสิทธิ์เขียนโฟลเดอร์ storage');
        }
        static::prune();

        return $name;
    }

    /** ไฟล์สำรองเปิดอ่านได้จนจบ และบรรทัดสุดท้ายเป็น MARKER (อ่านทีละก้อน ไม่โหลดทั้งไฟล์เข้าหน่วยความจำ) */
    public static function verify(string $file): bool
    {
        if (! is_file($file) || filesize($file) < 20) {
            return false;
        }
        $gz = @gzopen($file, 'rb');
        if (! $gz) {
            return false;
        }
        $tail = '';
        while (! gzeof($gz)) {
            $chunk = gzread($gz, 65536);
            if ($chunk === false) {
                gzclose($gz);

                return false;
            }
            $tail = substr($tail.$chunk, -64);
        }
        gzclose($gz);

        return str_ends_with(rtrim($tail), static::MARKER);
    }

    /** ข้อความภาษาไทยสำหรับแสดงบนหน้าเว็บ (ไม่ส่งข้อความ exception ดิบที่อาจมี SQL หรือ path ออกไป) */
    public static function explain(\Throwable $e): string
    {
        return $e instanceof BackupFailed ? $e->getMessage() : 'ตรวจพื้นที่ว่างบนโฮสต์และการเชื่อมต่อฐานข้อมูล (รายละเอียดอยู่ใน storage/logs)';
    }

    public static function prune(): void
    {
        foreach (array_slice(static::list(), static::KEEP) as $old) {
            @unlink(static::dir().'/'.$old['name']);
        }
    }
}
