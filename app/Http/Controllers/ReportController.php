<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\CalendarService;
use App\Services\ReportService;
use App\Services\Sheet;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Reports;
use App\Support\Ui\Ui;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** รายงาน 8 ตัว ผู้ดูแลทั้งทีมเห็นทุกคน เซลส์เห็นเฉพาะของตัวเอง ทั้งบนจอ กระดาษ และ Excel */
class ReportController extends Controller
{
    /** ดึงได้ครั้งละไม่เกิน 3 ปี โฮสต์เล็กจึงไม่หยุดกลางทาง */
    private const MAX_DAYS = 1100;

    public function __construct(private ReportService $reports, private WorkspaceContext $ctx, private CalendarService $calendar, private Audit $audit) {}

    public function index(): View
    {
        return view('reports.index', ['groups' => collect(Reports::ALL)->map(fn ($r, $k) => $r + ['key' => $k])->groupBy('group'), 'team' => $this->team()]);
    }

    public function show(string $report): View
    {
        [$meta, $from, $to, $data, $who] = $this->run($report);
        $rows = $this->sort($data['tables'][0]);
        if (count($rows) > 20) { // ผลรวมยังเป็นของทุกแถว
            $per = Ui::perPage([20, 50, 100]);
            $page = min(max(1, (int) Ui::q('page')), (int) ceil(count($rows) / $per));
            $data['page'] = new LengthAwarePaginator(array_slice($rows, ($page - 1) * $per, $per), count($rows), $per, $page, ['path' => request()->url()]);
            $rows = $data['page']->items();
        }
        $data['tables'][0]['rows'] = $rows;

        return view('reports.show', compact('report', 'meta', 'from', 'to', 'data') + ['presets' => $this->presets($meta), 'span' => $this->span($meta, $from, $to), 'scope' => $this->scope($who), 'team' => $this->team(), 'people' => $this->team() ? $this->calendar->people() : [], 'query' => $this->query($report)]);
    }

    public function print(string $report): View
    {
        [$meta, $from, $to, $data, $who] = $this->run($report);
        $data['tables'][0]['rows'] = $this->sort($data['tables'][0]);
        $span = $this->span($meta, $from, $to);
        $this->audit->log('report.print', 'พิมพ์รายงาน'.$meta['label'].' '.$span, [], $this->ctx->id());

        return view('reports.print', compact('report', 'meta', 'data', 'span') + ['query' => $this->query($report), 'scope' => $this->scope($who)]);
    }

    public function export(string $report, Sheet $sheet)
    {
        [$meta, $from, $to, $data, $who] = $this->run($report);
        $data['tables'][0]['rows'] = $this->sort($data['tables'][0]);
        $span = $this->span($meta, $from, $to);
        $this->audit->log('report.export', 'ส่งออกรายงาน'.$meta['label'].' '.$span, [], $this->ctx->id());
        $lines = [[$this->scope($who).' '.$span]];
        foreach ($data['tables'] as $t) {
            $sub = collect($t['rows'])->contains(fn ($r) => ! empty($r['_sub']));
            $names = [];
            foreach (array_values($t['cols']) as $i => $c) {
                $names[] = $c[0].(['money' => ' (บาท)', 'days' => ' (วัน)'][$c[1]] ?? '');
                if ($i === 0 && $sub) {
                    $names[] = 'บริษัท';
                }
            }
            array_push($lines, [''], ...(empty($t['title']) ? [] : [[$t['title']]]), ...[$names]);
            foreach ($t['rows'] as $r) {
                $lines[] = $this->line($t['cols'], $r, $sub);
            }
            if ($t['rows'] && $t['sum']) {
                $lines[] = $this->line($t['cols'], [array_key_first($t['cols']) => 'รวม'] + $t['sum'], $sub);
            }
        }

        return $sheet->download('dealone-'.$report.'-'.($meta['range'] === 'now' ? today()->toDateString() : $from.'-'.$to).'.xlsx', [$meta['label']], $lines);
    }

    /* ---------------- ภายใน ---------------- */

    private function line(array $cols, array $r, bool $sub): array
    {
        $out = [];
        foreach ($cols as $k => $c) {
            $v = $r[$k] ?? null;
            $out[] = match (true) {
                $v === null => '',
                $c[1] === 'money' => $v / 100,
                $c[1] === 'date' => $v->format('d/m/').((int) $v->format('Y') + 543),
                $c[1] === 'rate' && ! is_string($v) => round((float) $v, 1),
                in_array($c[1], ['int', 'days'], true) => (int) $v,
                default => (string) $v,
            };
            if ($sub && count($out) === 1) {
                $out[] = (string) ($r['_sub'] ?? '');
            }
        }

        return $out;
    }

    private function team(): bool
    {
        return auth()->user()->can(Permissions::MANAGE);
    }

    private function scope(?int $who): string
    {
        return $this->ctx->current()->name.' · '.($who === null ? 'ทั้งทีม' : ($this->calendar->people()[$who] ?? 'ของฉัน'));
    }

    /** @return array{0: array, 1: string, 2: string, 3: array, 4: ?int} */
    private function run(string $key): array
    {
        $meta = Reports::ALL[$key] ?? abort(404);
        [$from, $to] = $this->range($meta);
        // ค่าใน URL ใช้ได้เฉพาะคนที่ดูแลทั้งทีม เซลส์ได้ของตัวเองเสมอ
        $who = $this->team() ? (isset($this->calendar->people()[(int) Ui::q('who')]) ? (int) Ui::q('who') : null) : (int) auth()->id();
        function_exists('set_time_limit') && @set_time_limit(60);

        return [$meta, $from, $to, $this->reports->build($key, $from, $to, $who), $who];
    }

    /** @return array{0: string, 1: string} */
    private function range(array $meta): array
    {
        $day = fn (string $n) => preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/', Ui::q($n), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? Ui::q($n) : null;
        $end = $meta['range'] === 'due' ? today()->endOfMonth() : today();
        $to = $day('to') ?? $end->toDateString();
        $from = $day('from') ?? ($day('to') ? Carbon::parse($to)->startOfMonth() : ($meta['range'] === 'year' ? today()->startOfYear() : today()->startOfMonth()))->toDateString();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [max($from, Carbon::parse($to)->subDays(self::MAX_DAYS)->toDateString()), $to];
    }

    private function span(array $meta, string $from, string $to): string
    {
        return $meta['range'] === 'now' ? 'ณ '.Ui::date(today(), 'long') : ($from === $to ? Ui::date($from, 'long') : Ui::date($from, 'long').' ถึง '.Ui::date($to, 'long'));
    }

    /** ช่วงที่ใช้บ่อย @return array<int, array{label: string, url: string, on: bool}> */
    private function presets(array $meta): array
    {
        if ($meta['range'] === 'now') {
            return [];
        }
        $t = today();
        $m = $t->copy()->startOfMonth();
        $list = ['เดือนนี้' => [$m, $meta['range'] === 'due' ? $t->copy()->endOfMonth() : $t], 'เดือนก่อน' => [$m->copy()->subMonthNoOverflow(), $m->copy()->subDay()], '3 เดือน' => [$m->copy()->subMonthsNoOverflow(2), $t], 'ปีนี้' => [$t->copy()->startOfYear(), $meta['range'] === 'due' ? $t->copy()->endOfYear() : $t], 'ปีก่อน' => [$t->copy()->subYearNoOverflow()->startOfYear(), $t->copy()->subYearNoOverflow()->endOfYear()]];
        [$from, $to] = $this->range($meta);
        $out = [];
        foreach ($list as $label => [$a, $b]) {
            $out[] = ['label' => $label, 'url' => Ui::url(['from' => $a->toDateString(), 'to' => $b->toDateString()]), 'on' => $from === $a->toDateString() && $to === $b->toDateString()];
        }

        return $out;
    }

    /** เงื่อนไขที่กำลังดู ใช้กับลิงก์พิมพ์และ Excel */
    private function query(string $report): array
    {
        return [$report] + array_filter(array_intersect_key(array_map(fn ($v) => is_scalar($v) ? (string) $v : '', request()->query()), array_flip(['from', 'to', 'who', 'sort', 'dir'])), fn ($v) => $v !== '');
    }

    private function sort(array $t): array
    {
        $k = Ui::q('sort');
        if (! isset($t['cols'][$k])) {
            return $t['rows'];
        }
        $v = fn ($r) => ($x = $r[$k] ?? null) instanceof \DateTimeInterface ? $x->getTimestamp() : $x;

        return collect($t['rows'])->sort(fn ($a, $b) => ($v($a) === null ? 1 : 0) <=> ($v($b) === null ? 1 : 0) ?: (Ui::q('dir') === 'desc' ? -1 : 1) * ($v($a) <=> $v($b)))->values()->all();
    }
}
