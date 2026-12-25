<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\LeadImport;
use App\Services\LeadService;
use App\Services\Sheet;
use App\Services\WorkspaceContext;
use App\Support\Ui\Ui;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Exception\OpenSpoutException;

class LeadImportController extends Controller
{
    public function __construct(private LeadImport $import, private WorkspaceContext $ctx) {}

    public function show(Request $request, LeadService $leads)
    {
        $rows = $this->load($request);

        return view('leads.import', ['rows' => $rows, 'new' => $rows ? $this->import->newIndustries($rows) : [], 'owners' => $leads->owners()]);
    }

    public function template(Request $request, Sheet $sheet)
    {
        return $sheet->download('dealone-import.xlsx', array_map(fn ($h) => $h === 'บริษัท' ? $h.'*' : $h, array_keys(LeadImport::COLUMNS)), [
            ['บริษัท ตัวอย่างโลจิสติกส์ จำกัด', 'ขนส่งและคลังสินค้า', 'example.com', '02-000-0000', 'รับส่งสินค้าทั่วประเทศ มีคลัง 3 แห่ง', 'จดคิวรถใน Excel', 'เว็บไซต์ลูกค้า', 'กรุงเทพ, ขนส่ง', 'แถวตัวอย่าง ลบก่อนนำเข้า', 'คุณสมศรี ตัวอย่าง', 'ผู้จัดการฝ่ายปฏิบัติการ', '081-000-0000', 'somsri@example.com', $request->user()->email],
        ]);
    }

    public function check(Request $request)
    {
        $file = $request->validate(['file' => ['required', 'file', 'extensions:xlsx,csv', 'max:4096']], ['file.extensions' => 'ใช้ได้เฉพาะไฟล์ .xlsx หรือ .csv', 'file.max' => 'ไฟล์ต้องไม่เกิน 4 MB'], ['file' => 'ไฟล์ Excel'])['file'];
        try {
            $out = $this->import->check($file->getRealPath(), strtolower($file->getClientOriginalExtension()) === 'csv');
        } catch (OpenSpoutException) {
            $out = ['error' => 'เปิดไฟล์นี้ไม่ได้ เปิดใน Excel แล้วบันทึกเป็น .xlsx อีกครั้ง'];
        }
        if ($out['error']) {
            throw ValidationException::withMessages(['file' => $out['error']]);
        }
        Storage::disk('local')->put($this->path($request), json_encode($out['rows'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));

        return redirect()->route('leads.import');
    }

    public function store(Request $request, Audit $audit)
    {
        $rows = $this->load($request);
        if (! $rows) {
            return Ui::fail('ไม่พบไฟล์ที่ตรวจไว้ เลือกไฟล์ใหม่อีกครั้ง');
        }
        $n = $this->import->save($rows);
        Storage::disk('local')->delete($this->path($request));
        $audit->log('lead.import', 'นำเข้าลีดจาก Excel '.$n.' ราย', [], $this->ctx->id());

        return Ui::done('นำเข้า '.$n.' รายแล้ว', to: route('leads.index', ['sort' => 'new', 'dir' => 'desc']));
    }

    public function cancel(Request $request)
    {
        Storage::disk('local')->delete($this->path($request));

        return redirect()->route('leads.import');
    }

    /** แยกตามพื้นที่ สลับพื้นที่ระหว่างตรวจไฟล์แล้วไม่นำเข้าผิดทีม */
    private function path(Request $request): string
    {
        return 'imports/leads-'.$this->ctx->id().'-'.$request->user()->id.'.json';
    }

    private function load(Request $request): ?array
    {
        return json_decode((string) Storage::disk('local')->get($this->path($request)), true);
    }
}
