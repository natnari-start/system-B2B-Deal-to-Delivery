@props(['ph' => 'ค้นหา', 'fields' => [], 'excel' => null, 'cols' => true, 'search' => true])
{{--
    แถบค้นหาและตัวกรอง ส่งเป็น GET ธรรมดา JS ทำให้ไม่ต้องโหลดทั้งหน้า
    :fields="[['name' => 'grp', 'label' => 'กลุ่ม', 'opts' => ['a' => 'โรงแรม']], ['name' => 'from', 'label' => 'ตั้งแต่วันที่', 'type' => 'date']]"
    มือถือ: ตัวกรองย้ายไปอยู่ในแผ่นล่างเอง
--}}
@php $ui = \App\Support\Ui\Ui::class; @endphp
<form method="get" role="search" {{ $attributes->class(['ui-filter']) }}>
    @if ($search)<div class="f-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" class="form-control" name="q" value="{{ $ui::q('q') }}" placeholder="{{ $ph }}" aria-label="ค้นหาในรายการ" autocomplete="off"></div>@endif
    @foreach ($fields as $f)
        <div class="f-field">
            <label for="lf_{{ $f['name'] }}">{{ $f['label'] }}</label>
            @if (($f['type'] ?? 'select') === 'date')
                <input class="form-control" id="lf_{{ $f['name'] }}" name="{{ $f['name'] }}" data-ux-date value="{{ $ui::q($f['name']) }}">
            @else
                <select class="form-select" id="lf_{{ $f['name'] }}" name="{{ $f['name'] }}">
                    <option value="">{{ $f['all'] ?? 'ทั้งหมด' }}</option>
                    @foreach ($ui::opts($f['opts']) as $o)<option value="{{ $o['value'] }}" @selected($ui::q($f['name']) === $o['value'])>{{ $o['label'] }}</option>@endforeach
                </select>
            @endif
        </div>
    @endforeach
    <div class="f-actions">
        @if ($fields)<button type="button" class="btn btn-light ui-filter-toggle" data-ux-filters aria-label="ตัวกรอง" title="ตัวกรอง"><i class="bi bi-sliders" aria-hidden="true"></i><span class="visually-hidden">ตัวกรอง</span><span data-fn></span></button>@endif
        @if ($cols)<button type="button" class="btn btn-light ux-hide-m" data-ux-cols aria-label="เลือกคอลัมน์" title="เลือกคอลัมน์"><i class="bi bi-layout-three-columns" aria-hidden="true"></i></button>@endif
        @if ($excel)<a class="btn btn-light ux-hide-m" href="{{ $excel }}" download><i class="bi bi-file-earmark-excel" aria-hidden="true"></i>ส่งออก Excel</a>@endif
    </div>
    <noscript><button type="submit" class="btn btn-primary">ค้นหา</button></noscript>
</form>
