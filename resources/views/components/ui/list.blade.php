@props(['key', 'unit' => 'รายการ', 'bulk' => [], 'side' => false, 'sideId' => null])
{{--
    กรอบหน้ารายการ ใส่ slot: kpis, filter, views, chips, panel และตารางใน slot หลัก (ตัวอย่างเต็มดู example-list-v5.blade.php)
    side = มีแผงขวา (แถวต้องมี data-panel="ลิงก์ของแผง") ไม่มีแผงใส่ data-href ที่แถวแทน
    :bulk="[['label' => 'ลบ', 'icon' => 'trash3', 'tone' => 'danger', 'url' => route('x.bulk.delete'), 'undo' => route('x.bulk.restore')]]"
--}}
<div data-ux-list data-key="{{ $key }}" data-unit="{{ $unit }}" @if ($bulk) data-ux-bulk="{{ \App\Support\Ui\Ui::json(array_values($bulk)) }}" @endif>
    @isset($kpis)<div data-ux-swap="kpi">{{ $kpis }}</div>@endisset
    {{ $filter ?? '' }}
    {{ $views ?? '' }}
    <div class="ux-chips" data-ux-swap="chips">{{ $chips ?? '' }}</div>
    <div @class(['ui-split', 'no-panel' => ! $side])>
        <div class="min-w-0" data-ux-swap="body">{{ $slot }}</div>
        @if ($side)<aside class="ui-panel" aria-label="รายละเอียด" data-ux-panel @if ($sideId) data-id="{{ $sideId }}" @endif>@isset($panel){{ $panel }}@else<x-ui.empty icon="hand-index" title="เลือกรายการ" text="แตะแถวในตารางเพื่อดูรายละเอียด" />@endisset</aside>@endif
    </div>
</div>
