@extends('layouts.admin')

@section('title', $d->exists ? 'แก้ข้อมูลดีล' : 'เปิดดีล')
@section('page-title', $d->exists ? 'แก้ข้อมูลดีล' : 'เปิดดีล')
@section('no-page-head', '1')

@section('content')
<x-ui.head :title="$d->exists ? 'แก้ข้อมูลดีล' : 'เปิดดีล'" icon="briefcase" :sub="$l->company"><a class="btn btn-light" href="{{ $d->exists ? route('deals.show', $d) : route('leads.show', $l) }}">ยกเลิก</a></x-ui.head>
<form method="POST" action="{{ $d->exists ? route('deals.update', $d) : route('deals.store', $l) }}" class="ux-form is-plain" novalidate>
    @csrf @if ($d->exists) @method('PUT') @endif
    <div class="ui-card"><div class="ux-fields">
        <x-ui.field name="name" label="ชื่อดีล" req max="160" wide :value="$d->name" ph="เช่น ระบบรับสายอัตโนมัติ 12 สาขา" />
        <x-ui.field name="products[]" id="f_products" label="สินค้า" type="multi" :opts="$products" :value="$has" wide ph="เลือกจากแคตตาล็อก" req="เลือกสินค้าอย่างน้อย 1 รายการ" />
        <x-ui.field name="value" label="มูลค่าโดยประมาณ" type="money" :value="\App\Support\Money::input($d->value)" hint="ยังไม่รู้เว้นว่างได้ แก้ภายหลังได้" />
    </div><div class="ux-hide-m mt-3"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i>{{ $d->exists ? 'บันทึก' : 'เปิดดีล' }}</button></div></div>
    <div class="ux-dock"><div><small>{{ $l->company }}</small></div><button type="submit" class="btn btn-primary">{{ $d->exists ? 'บันทึก' : 'เปิดดีล' }}</button></div>
</form>
@endsection
