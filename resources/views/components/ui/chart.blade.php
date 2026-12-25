@props(['type' => 'line', 'labels' => [], 'series' => [], 'items' => [], 'unit' => 'int', 'height' => 240, 'empty' => ''])
{{--
    กราฟ SVG ไม่ใช้ไลบรารี มีปุ่มดูเป็นตารางและสถานะว่างให้เอง
    <x-ui.chart type="line" :labels="$days" :series="[['name' => 'รายรับ', 'values' => $in], ['name' => 'รายจ่าย', 'values' => $out]]" unit="baht" />
    <x-ui.chart type="bars" ... />   <x-ui.chart type="seg" :items="[['label' => 'ว่าง', 'value' => 12]]" />
--}}
@php $unit = $type === 'seg' && in_array($unit, ['int', 'baht', 'pct'], true) ? '' : $unit; /* seg แสดง unit เป็นคำต่อท้ายตัวเลข เช่น คัน */ @endphp
<div {{ $attributes }} data-ux-chart="{{ \App\Support\Ui\Ui::json(array_filter(compact('type', 'unit', 'height', 'empty')) + ['labels' => array_values($labels), 'series' => array_values($series), 'items' => array_values($items)]) }}"></div>
