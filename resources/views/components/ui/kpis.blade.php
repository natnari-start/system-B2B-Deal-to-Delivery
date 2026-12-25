@props(['items' => [], 'n' => null, 'param' => 'k'])
{{--
    แถบตัวเลข ใส่ key แล้วกดกรองรายการได้ (?k=key กดซ้ำยกเลิก) ใส่ url แล้วกดไปหน้าอื่น
    <x-ui.kpis :items="[
        ['label' => 'ลูกค้าทั้งหมด', 'num' => 120, 'unit' => 'ราย', 'icon' => 'people', 'lead' => true],
        ['label' => 'ค้างชำระ', 'num' => 8, 'sub' => '฿52,000', 'icon' => 'exclamation-circle', 'tint' => 'danger', 'key' => 'owe'],
        ['label' => 'รายรับวันนี้', 'num' => '฿12,500', 'icon' => 'cash-coin', 'delta' => '+12%', 'sub' => 'จากเมื่อวาน', 'spark' => [3, 5, 4, 8]],
    ]" />
    visible => false ซ่อนการ์ดที่ผู้ใช้ไม่มีสิทธิ์ จำนวนคอลัมน์ปรับเอง
--}}
@php
    $items = array_values(array_filter($items, fn ($k) => $k['visible'] ?? true));
    $now = \App\Support\Ui\Ui::q($param);
@endphp
<div {{ $attributes->class(['ui-kpis']) }} style="--n:{{ $n ?? max(1, count($items)) }}">
    @foreach ($items as $k)
        @php
            $key = $k['key'] ?? null;
            $on = $key !== null && $key !== '' && $now === (string) $key;
            $href = $k['url'] ?? ($key !== null ? \App\Support\Ui\Ui::url([$param => $on || $key === '' ? null : $key]) : null);
            $tag = $href ? 'a' : 'div';
            $lead = ! empty($k['lead']);
            $num = is_int($k['num']) ? number_format($k['num']) : $k['num'];
            $down = str_starts_with((string) ($k['delta'] ?? ''), '-');
            $cls = 'ui-kpi'.($lead ? ' is-lead' : '').($on ? ' is-active' : '').(isset($k['spark']) ? ' has-spark' : '').(($k['spark'] ?? null) === [] ? ' no-spark' : '');
        @endphp
        <{{ $tag }} class="{{ $cls }}" @if ($href) href="{{ $href }}" @endif @if ($on) aria-current="true" @endif>
            @if (isset($k['spark']))
                <span class="top"><span class="ico {{ $lead ? '' : 'tint-'.($k['tint'] ?? 'primary') }}"><i class="bi bi-{{ $k['icon'] }}" aria-hidden="true"></i></span><span class="lbl">{{ $k['label'] }}</span></span>
                <span class="num">{{ $num }}@if (! empty($k['unit'])) <small>{{ $k['unit'] }}</small>@endif</span>
                <span class="sub">@if (! empty($k['delta']))<span class="ux-delta {{ ! empty($k['bad']) ? 'is-bad' : '' }}"><i class="bi bi-arrow-{{ $down ? 'down' : 'up' }}-short" aria-hidden="true"></i>{{ ltrim($k['delta'], '+-') }}</span>@endif<span>{{ $k['sub'] ?? '' }}</span></span>
                @if ($k['spark'])<span data-ux-spark="{{ \App\Support\Ui\Ui::json(array_values($k['spark'])) }}" data-color="{{ $lead ? '#fff' : ($k['color'] ?? '') }}"></span>@endif
            @else
                <span class="ico {{ $lead ? '' : 'tint-'.($k['tint'] ?? 'primary') }}"><i class="bi bi-{{ $k['icon'] }}" aria-hidden="true"></i></span>
                <span class="txt"><span class="lbl">{{ $k['label'] }}</span><span class="num">{{ $num }}@if (! empty($k['unit'])) <small>{{ $k['unit'] }}</small>@endif</span>@if (! empty($k['sub']))<span class="sub">{{ $k['sub'] }}</span>@endif</span>
            @endif
        </{{ $tag }}>
    @endforeach
</div>
