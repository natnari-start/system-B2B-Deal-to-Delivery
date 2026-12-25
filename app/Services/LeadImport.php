<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\User;
use App\Support\LeadKeys;
use Illuminate\Support\Facades\DB;

/** นำเข้าลีดจาก Excel: ตรวจทุกแถวแล้วให้ดูก่อน ยังไม่บันทึกจนกว่าจะกดยืนยัน */
class LeadImport
{
    public const MAX = 500;

    /** หัวตาราง => [ช่อง, ยาวสุด] ลำดับคอลัมน์ในไฟล์สลับกันได้ */
    public const COLUMNS = [
        'บริษัท' => ['company', 160], 'อุตสาหกรรม' => ['industry', 80], 'เว็บไซต์' => ['website', 190], 'เบอร์บริษัท' => ['phone', 30], 'รายละเอียดธุรกิจ' => ['about', 2000],
        'ระบบปัจจุบัน' => ['current_system', 500], 'แหล่งที่มา' => ['source', 40], 'แท็ก' => ['tags', 300], 'โน้ตฝ่ายขาย' => ['note', 2000],
        'ชื่อผู้ติดต่อ' => ['c_name', 120], 'ตำแหน่ง' => ['c_title', 120], 'เบอร์ผู้ติดต่อ' => ['c_phone', 30], 'อีเมลผู้ติดต่อ' => ['c_email', 120], 'อีเมลผู้ดูแล' => ['owner', 120],
    ];

    private ?array $people = null;

    public function __construct(private Sheet $sheet, private WorkspaceContext $ctx, private LeadService $leads, private DoNotContact $dnc) {}

    /** @return array{error: ?string, rows: array} */
    public function check(string $path, bool $csv): array
    {
        $map = null;
        $rows = [];
        foreach ($this->sheet->read($path, $csv) as $n => $cells) {
            if ($map === null) {
                $map = [];
                foreach ($cells as $i => $h) {
                    $h = trim(str_replace(["\u{FEFF}", '*'], '', is_scalar($h) ? (string) $h : ''));
                    if (isset(self::COLUMNS[$h])) {
                        $map[$h] = $i;
                    }
                }
                if (! isset($map['บริษัท'])) {
                    return ['error' => 'ไม่พบหัวตาราง บริษัท ในแถวแรก ใช้ไฟล์ตัวอย่างเป็นต้นแบบ', 'rows' => []];
                }

                continue;
            }
            $in = array_map(fn ($i) => $this->text($cells[$i] ?? null), $map);
            if (! array_filter($in, fn ($v) => $v !== null)) {
                continue;
            }
            if (count($rows) >= self::MAX) {
                return ['error' => 'นำเข้าได้ครั้งละไม่เกิน '.self::MAX.' ราย แบ่งไฟล์แล้วลองใหม่', 'rows' => []];
            }
            $rows[] = ['line' => $n] + $this->row($in);
        }
        if (! $rows) {
            return ['error' => 'ไฟล์นี้ไม่มีข้อมูลลีด', 'rows' => []];
        }

        return ['error' => null, 'rows' => $this->mark($rows)];
    }

    /** หาแถวซ้ำในไฟล์และในระบบ ทำเป็นชุดเดียว ไม่ถามฐานข้อมูลทีละแถว */
    private function mark(array $rows): array
    {
        $have = [];
        foreach (Lead::here()->get(['id', 'company', 'company_key', 'domain', 'phone_key']) as $l) {
            foreach (['n:'.$l->company_key, $l->domain ? 'd:'.$l->domain : null, $l->phone_key ? 'p:'.$l->phone_key : null] as $k) {
                $k && $have[$k] ??= $l->company;
            }
        }
        foreach (Contact::here()->whereHas('lead')->with('lead:id,company')->get(['id', 'lead_id', 'phone_key', 'email']) as $c) {
            foreach ([$c->phone_key ? 'p:'.$c->phone_key : null, $c->email ? 'e:'.$c->email : null] as $k) {
                $k && $have[$k] ??= $c->lead->company;
            }
        }
        $seen = [];
        $stop = $this->dnc->all();
        foreach ($rows as &$r) {
            $keys = $r['keys'];
            unset($r['keys']);
            $r['dup'] = null;
            if ($r['errors']) {
                continue;
            }
            $d = $r['data'];
            if ($stop && array_intersect_key($this->dnc->hashes([$d['phone'], $d['c_phone']], [$d['c_email']], $d['website'], $d['company'], true), $stop)) {
                $r['errors'][] = 'อยู่ในรายชื่อห้ามติดต่อ';

                continue;
            }
            foreach ($keys as $k) {
                if (isset($have[$k])) {
                    $r['dup'] = 'มีในระบบแล้ว: '.$have[$k];
                    break;
                }
                if (isset($seen[$k])) {
                    $r['dup'] = 'ซ้ำกับแถวที่ '.$seen[$k];
                    break;
                }
            }
            if (! $r['dup']) {
                foreach ($keys as $k) {
                    $seen[$k] = $r['line'];
                }
            }
        }

        return $rows;
    }

    /** บันทึกเฉพาะแถวที่ผ่านและไม่ซ้ำ ทั้งหมดหรือไม่เลย ตรวจซ้ำอีกครั้งเผื่อมีคนเพิ่มระหว่างที่เปิดหน้านี้ */
    public function save(array $rows): int
    {
        $ok = array_filter($rows, fn ($r) => ! $r['errors'] && ! $r['dup']);
        $ok = array_filter($this->mark(array_map(fn ($r) => $r + ['keys' => $this->keys($r['data'])], $ok)), fn ($r) => ! $r['dup'] && ! $r['errors']);
        $owners = $this->leads->owners();

        return DB::transaction(function () use ($ok, $owners) {
            $ids = [];
            $told = [];
            foreach ($ok as $r) {
                $d = $r['data'];
                $name = (string) $d['industry'];
                $ids[$name] ??= $this->leads->industry($name);
                $l = Lead::create([
                    'workspace_id' => $this->ctx->id(), 'industry_id' => $ids[$name], 'owner_id' => isset($owners[$d['owner_id']]) ? $d['owner_id'] : null, 'created_by' => auth()->id(),
                ] + array_intersect_key($d, array_flip(['company', 'website', 'phone', 'about', 'current_system', 'source', 'note'])));
                if ($d['tags']) {
                    $ids['t:'.$d['tags']] ??= $this->leads->tags($d['tags']);
                    $l->tags()->sync($ids['t:'.$d['tags']]);
                }
                if ($d['c_name']) {
                    Contact::create(['workspace_id' => $l->workspace_id, 'lead_id' => $l->id, 'name' => $d['c_name'], 'title' => $d['c_title'], 'phone' => $d['c_phone'], 'email' => $d['c_email'], 'is_main' => true]);
                }
                $this->leads->refresh($l);
                $told[$l->owner_id ?? 0][] = $l;
            }
            unset($told[0], $told[auth()->id()]);
            foreach ($told as $to => $list) {
                $this->leads->tell($to, $list);
            }

            return count($ok);
        });
    }

    /** @return array<int, string> อุตสาหกรรมที่ยังไม่มี จะถูกเพิ่มให้ */
    public function newIndustries(array $rows): array
    {
        $have = Industry::here()->pluck('name')->map(fn ($n) => mb_strtolower($n))->flip();

        return collect($rows)->filter(fn ($r) => ! $r['errors'] && ! $r['dup'])->pluck('data.industry')->filter()->unique(fn ($n) => mb_strtolower($n))->reject(fn ($n) => isset($have[mb_strtolower($n)]))->values()->all();
    }

    private function row(array $in): array
    {
        $err = [];
        $d = [];
        foreach (self::COLUMNS as $h => [$k, $max]) {
            $d[$k] = $in[$h] ?? null;
            if (mb_strlen((string) $d[$k]) > $max) {
                $err[] = $h.' ยาวเกิน '.$max.' ตัวอักษร';
            }
        }
        if (! $d['company']) {
            $err[] = 'ไม่มีชื่อบริษัท';
        }
        if ($d['source'] !== null) {
            $hit = array_search($d['source'], Lead::SOURCES, true);
            if ($hit === false) {
                $err[] = 'แหล่งที่มา ใช้ได้เฉพาะ '.implode(', ', Lead::SOURCES);
            }
            $d['source'] = $hit ?: null;
        }
        if ($d['website'] !== null && ! preg_match('#^(https?://)?[^\s/]+\.[^\s]+$#iu', $d['website'])) {
            $err[] = 'เว็บไซต์ไม่ถูกรูปแบบ';
        }
        if ($d['c_email'] !== null && ! filter_var($d['c_email'], FILTER_VALIDATE_EMAIL)) {
            $err[] = 'อีเมลผู้ติดต่อไม่ถูกรูปแบบ';
        }
        // Excel ตัดเลข 0 หน้าเบอร์ทิ้งเมื่อช่องเป็นตัวเลข
        foreach (['phone', 'c_phone'] as $k) {
            if ($d[$k] !== null && preg_match('/^[1-9]\d{7,8}$/', $d[$k])) {
                $d[$k] = '0'.$d[$k];
            }
        }
        if (! $d['c_name'] && ($d['c_phone'] || $d['c_email'])) {
            $d['c_name'] = 'ผู้ติดต่อ';
        }
        $people = $this->people();
        $d['owner_id'] = $d['owner'] === null ? auth()->id() : ($people[mb_strtolower($d['owner'])] ?? null);
        if ($d['owner'] !== null && ! $d['owner_id']) {
            $err[] = 'ไม่พบผู้ดูแล '.$d['owner'].' ในทีมนี้';
        }

        return ['data' => $d, 'errors' => $err, 'keys' => $err ? [] : $this->keys($d)];
    }

    /** อีเมล => เลขบัญชี ของคนที่รับลีดได้ */
    private function people(): array
    {
        return $this->people ??= User::whereKey(array_keys($this->leads->owners()))->pluck('id', 'email')->all();
    }

    private function keys(array $d): array
    {
        $p = LeadKeys::phone($d['phone']);
        $q = LeadKeys::phone($d['c_phone']);
        $w = LeadKeys::domain($d['website']);

        return array_values(array_filter(['n:'.LeadKeys::company($d['company']), $w ? 'd:'.$w : null, $p ? 'p:'.$p : null, $q ? 'p:'.$q : null, $d['c_email'] ? 'e:'.mb_strtolower($d['c_email']) : null]));
    }

    private function text(mixed $v): ?string
    {
        if ($v instanceof \DateTimeInterface) {
            $v = $v->format('Y-m-d');
        }
        $v = is_float($v) && floor($v) === $v ? sprintf('%.0f', $v) : (is_scalar($v) ? (string) $v : '');
        $v = trim((string) preg_replace('/[^\S\n]+/u', ' ', $v));

        return $v === '' ? null : $v;
    }
}
