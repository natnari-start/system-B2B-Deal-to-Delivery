<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** อ่านและเขียน Excel ทีละแถว ใช้หน่วยความจำน้อย เหมาะกับโฮสต์เล็ก */
class Sheet
{
    /** ข้อความเขียนเป็นข้อความเสมอ ค่าที่ขึ้นต้นด้วย = จึงไม่กลายเป็นสูตร */
    public function download(string $name, array $head, iterable $rows): BinaryFileResponse
    {
        $file = tempnam(sys_get_temp_dir(), 'dlo');
        $w = new Writer;
        $w->openToFile($file);
        $w->addRow(Row::fromValuesWithStyle($head, (new Style)->withFontBold(true)));
        foreach ($rows as $r) {
            $w->addRow(new Row(array_map(fn ($v) => is_string($v) && $v !== '' ? new StringCell($v) : Cell::fromValue($v), array_values($r))));
        }
        $w->close();

        return response()->download($file, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    /** @return \Generator<int, array> แถวแรกของชีตแรกเป็นแถวที่ 1 */
    public function read(string $path, bool $csv = false): \Generator
    {
        $r = $csv ? new CsvReader : new XlsxReader;
        $r->open($path);
        try {
            foreach ($r->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $n => $row) {
                    yield $n => $row->toArray();
                }
                break;
            }
        } finally {
            $r->close();
        }
    }
}
