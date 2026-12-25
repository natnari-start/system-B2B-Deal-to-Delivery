@php $row = fn ($put, $text, $refs, $label) => ['put' => $put, 'text' => $text, 'refs' => $refs, 'label' => $label];
$rows = [...array_map(fn ($x) => $row(['needs', $x['text']], $x['text'], $x['refs'], 'ลูกค้าพูดเอง'), $a['needs']), ...array_map(fn ($x) => $row(['promise', $x['text']], $x['text'], $x['refs'], 'เรารับปาก'), $a['promises'])];
if ($a['next_step'] !== '') { $rows[] = $row(['next_step', $a['next_step']], $a['next_step'], $a['next_refs'], 'ขั้นตอนถัดไป'); }
if ($a['follow_on'] !== '') { $rows[] = $row(['follow_on', $a['follow_on'], $a['agreed'] ? 'agreed' : 'team'], \App\Support\Ui\Ui::date($a['follow_on'], 'full').($a['agreed'] ? ' ลูกค้าตกลงแล้ว' : ' ทีมวางแผนเอง'), [], 'วันติดตาม'); } @endphp
<div class="dl-ai-r"><p class="mb-2"><b>ติ๊กเฉพาะข้อที่ถูกต้อง</b> แล้วกดใส่ลงฟอร์ม</p>
@foreach ($rows as $x)<label class="dl-ai-c"><input type="checkbox" class="form-check-input" data-ai-item="{{ \App\Support\Ui\Ui::json($x['put']) }}"><span class="min-w-0"><small>{{ $x['label'] }}</small>{{ $x['text'] }}@include('ai.refs', ['refs' => $x['refs']])</span></label>@endforeach
@include('ai.foot')
<div class="dl-acts"><button type="button" class="btn btn-primary" data-ai-fill data-used="{{ route('ai.verdict', $r) }}"><i class="bi bi-box-arrow-in-down" aria-hidden="true"></i>ใส่ข้อที่ติ๊กลงฟอร์ม</button><button type="button" class="btn btn-light" data-ai-close>ปิด</button></div></div>
