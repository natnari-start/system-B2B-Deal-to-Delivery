<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use App\Support\Ui\Ui;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(): View
    {
        return view('settings.audit', [
            'rows' => $this->query()->latest('id')->paginate(Ui::perPage([20, 50, 100])),
            'filters' => [
                ['name' => 'group', 'label' => 'เรื่อง', 'opts' => array_map(fn ($g) => $g[0], AuditLog::GROUPS)],
                ['name' => 'user', 'label' => 'ผู้ใช้', 'opts' => $this->people()],
                ['name' => 'from', 'label' => 'ตั้งแต่วันที่', 'type' => 'date'],
                ['name' => 'to', 'label' => 'ถึงวันที่', 'type' => 'date'],
            ],
        ]);
    }

    public function panel(int $log): View
    {
        return view('settings.audit-panel', ['log' => $this->scope()->findOrFail($log)]);
    }

    public function export()
    {
        return response()->streamDownload(function () {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['เวลา', 'ผู้ใช้', 'เรื่อง', 'รายละเอียด', 'IP'], escape: '');
            foreach ($this->query()->lazyById(500) as $l) {
                $row = [$l->created_at->format('Y-m-d H:i:s'), $l->user_name, $l->group()[0], $l->description, $l->ip];
                // ค่าที่ขึ้นต้นด้วย = + - @ ทำให้ Excel คิดว่าเป็นสูตร
                fputcsv($f, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $row), escape: '');
            }
            fclose($f);
        }, 'audit-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query()
    {
        $q = Ui::q('q');
        $day = fn (string $n) => preg_match('/^\d{4}-\d{2}-\d{2}$/', Ui::q($n)) ? rescue(fn () => Carbon::parse(Ui::q($n)), null, false) : null;

        return $this->scope()
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('description', 'like', Ui::like($q))->orWhere('user_name', 'like', Ui::like($q))))
            ->when(isset(AuditLog::GROUPS[Ui::q('group')]), fn ($x) => $x->where('action', 'like', Ui::q('group').'.%'))
            ->when(Ui::q('user') !== '', fn ($x) => $x->where('user_id', (int) Ui::q('user')))
            ->when($day('from'), fn ($x, $d) => $x->where('created_at', '>=', $d->startOfDay()))
            ->when($day('to'), fn ($x, $d) => $x->where('created_at', '<=', $d->endOfDay()));
    }

    /** เจ้าของระบบเห็นทั้งหมด คนอื่นเห็นเฉพาะพื้นที่ทำงานที่เปิดอยู่ */
    private function scope()
    {
        return AuditLog::query()->when(! auth()->user()->can(Permissions::SETTINGS), fn ($x) => $x->where('workspace_id', app(WorkspaceContext::class)->id()));
    }

    private function people(): array
    {
        $own = auth()->user()->can(Permissions::SETTINGS);

        return ($own ? User::query() : app(WorkspaceContext::class)->current()->users())->orderBy('name')->pluck('name', 'users.id')->all();
    }
}
