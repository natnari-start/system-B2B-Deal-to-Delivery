@props([
    'name', 'label' => '', 'type' => 'text', 'value' => null, 'req' => false, 'hint' => '', 'ph' => '', 'unit' => '',
    'opts' => [], 'wide' => false, 'rows' => 3, 'max' => null, 'min' => null, 'en' => false, 'accept' => 'image/*,.pdf', 'many' => false, 'id' => null,
])
{{--
    ช่องกรอกพร้อมป้าย ดาวบังคับ คำใบ้ และที่แสดงข้อผิดพลาด (ค่าเดิมจาก old() และ $errors ใส่ให้เอง)
    type: text email password money int phone idcard date select combo multi opts switch textarea file
    <x-ui.field name="phone" label="เบอร์โทร" type="phone" req />
    <x-ui.field name="owner_id" label="ผู้ดูแล" type="combo" :opts="$people" :value="$l->owner_id" />
    req="ข้อความเมื่อไม่กรอก" ได้ / en = ช่องอังกฤษ เตือนเมื่อลืมเปลี่ยนภาษา / วันที่ใช้ค่า yyyy-mm-dd ผู้ใช้เห็นเป็น พ.ศ.
--}}
@php
    $ui = \App\Support\Ui\Ui::class;
    $path = str_replace(['[]', '[', ']'], ['', '.', ''], $name);
    $id = $id ?? 'f_'.str_replace('.', '_', $path);
    $val = $type === 'password' || $type === 'file' ? null : old($path, $value);
    $val = $val instanceof \DateTimeInterface ? $val->format('Y-m-d') : ($val instanceof \BackedEnum ? $val->value : $val);
    $picked = array_map('strval', is_array($val) ? $val : ($val === null ? [] : [is_bool($val) ? (int) $val : $val]));
    $err = isset($errors) ? $errors->first($path) : '';
    $group = $type === 'opts' || $type === 'file';
    $wide = $wide || in_array($type, ['textarea', 'opts', 'file', 'switch'], true);
    $fmt = in_array($type, ['money', 'int', 'phone', 'idcard'], true) ? $type : null;
    $unit = $unit !== '' ? $unit : ($type === 'money' ? '฿' : '');
    $list = $ui::opts($opts);
@endphp
<div {{ $attributes->class(['ux-field', 'wide' => $wide, 'is-bad' => $err !== '']) }} @if ($req) data-req="{{ is_string($req) && $req !== '' && $req !== 'req' ? $req : 'กรุณากรอก'.$label }}" @endif>
    @if ($type === 'switch')
        <input type="hidden" name="{{ $name }}" value="0" data-no-draft>
        <label class="ux-switch" style="cursor:pointer"><span>{{ $label }}@if ($hint !== '')<small>{{ $hint }}</small>@endif</span><input type="checkbox" class="visually-hidden" name="{{ $name }}" value="1" @checked(in_array('1', $picked, true))><span class="tg"></span></label>
    @else
        @if ($group)<span class="lbl">{{ $label }}@if ($req) <span class="req">*</span>@endif</span>@else<label for="{{ $id }}">{{ $label }}@if ($req) <span class="req">*</span>@endif</label>@endif
        @if ($type === 'select')
            <select class="form-select" id="{{ $id }}" name="{{ $name }}">
                @if ($ph !== '')<option value="">{{ $ph }}</option>@endif
                @foreach ($list as $o)<option value="{{ $o['value'] }}" @selected(in_array($o['value'], $picked, true))>{{ $o['label'] }}</option>@endforeach
            </select>
        @elseif ($type === 'combo' || $type === 'multi')
            <select data-ux-combo id="{{ $id }}" name="{{ $name }}" @if ($type === 'multi') multiple @endif @if ($ph !== '') data-placeholder="{{ $ph }}" @endif>
                @if ($type === 'combo')<option value=""></option>@endif
                @foreach ($list as $o)<option value="{{ $o['value'] }}" @if ($o['sub'] !== '') data-sub="{{ $o['sub'] }}" @endif @if ($o['img'] !== '') data-img="{{ $o['img'] }}" @endif @if ($o['icon'] !== '') data-icon="{{ $o['icon'] }}" @endif @selected(in_array($o['value'], $picked, true))>{{ $o['label'] }}</option>@endforeach
            </select>
        @elseif ($type === 'opts')
            <div class="ux-opts">
                @foreach ($list as $o)<label class="ux-opt"><input type="radio" name="{{ $name }}" value="{{ $o['value'] }}" @checked(in_array($o['value'], $picked, true))><span>@if ($o['icon'] !== '')<i class="bi bi-{{ $o['icon'] }}" aria-hidden="true"></i>@endif{{ $o['label'] }}@if ($o['sub'] !== '')<small>{{ $o['sub'] }}</small>@endif</span></label>@endforeach
            </div>
        @elseif ($type === 'textarea')
            <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @if ($ph !== '') placeholder="{{ $ph }}" @endif @if ($max) maxlength="{{ $max }}" @endif>{{ $val }}</textarea>
        @elseif ($type === 'date')
            <input class="form-control" id="{{ $id }}" name="{{ $name }}" data-ux-date value="{{ $val }}" @if ($ph !== '') placeholder="{{ $ph }}" @endif @if ($min) min="{{ $min }}" @endif @if ($max) max="{{ $max }}" @endif>
        @elseif ($type === 'file')
            <label class="ux-drop"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i><b>{{ $ph !== '' ? $ph : 'ลากไฟล์มาวาง หรือแตะเพื่อเลือก' }}</b><span>{{ $hint !== '' ? $hint : 'รูปหรือ PDF ไม่เกิน 8 MB' }}</span><input type="file" name="{{ $name }}" accept="{{ $accept }}" @if ($many) multiple @endif></label>
        @else
            @if ($unit !== '')<div class="ux-affix">@if ($type === 'money')<span>{{ $unit }}</span>@endif @endif
            <input class="form-control" type="{{ in_array($type, ['password', 'email'], true) ? $type : 'text' }}" id="{{ $id }}" name="{{ $name }}" value="{{ $val }}" @if ($fmt) data-ux-fmt="{{ $fmt }}" @endif @if ($en || $type === 'email') data-ux-en @endif @if ($ph !== '') placeholder="{{ $ph }}" @endif @if ($max) maxlength="{{ $max }}" @endif autocomplete="{{ $type === 'password' ? 'current-password' : 'off' }}">
            @if ($unit !== '')@if ($type !== 'money')<span>{{ $unit }}</span>@endif</div>@endif
        @endif
        @if ($hint !== '' && $type !== 'file')<div class="hint">{{ $hint }}</div>@endif
    @endif
    <div class="err">{{ $err }}</div>
</div>
