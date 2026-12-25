@extends('layouts.admin')

@section('title', 'สำรองข้อมูล')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $keep = \App\Support\DbBackup::KEEP; @endphp
<x-ui.head title="สำรองข้อมูล" icon="database-down" sub="ไฟล์มีข้อมูลทั้งระบบ ดาวน์โหลดเก็บไว้นอกโฮสต์เป็นประจำ">
    <form method="POST" action="{{ route('settings.backup.store') }}" data-once>@csrf<button class="btn btn-primary"><i class="bi bi-database-down" aria-hidden="true"></i>สำรองตอนนี้</button></form>
</x-ui.head>

<x-ui.card title="ไฟล์สำรอง" icon="file-earmark-zip">
    <x-slot:more><span class="text-muted small">เก็บ {{ $keep }} ไฟล์ล่าสุด</span></x-slot:more>
    @forelse ($files as $f)
        <div class="file-row">
            <div class="grow"><b>{{ $ui::date(date('Y-m-d H:i:s', $f['time']), 'time') }}</b><small title="{{ $f['name'] }}">{{ number_format(max($f['size'], 1024) / 1024) }} KB{{ str_contains($f['name'], '-before') ? ' สำรองก่อนอัปเดต' : '' }}</small></div>
            <a class="ux-iconbtn" href="{{ route('settings.backup.download', $f['name']) }}" aria-label="ดาวน์โหลด" title="ดาวน์โหลด"><i class="bi bi-download" aria-hidden="true"></i></a>
            <button type="button" class="ux-iconbtn" data-ux-post="{{ route('settings.backup.delete', $f['name']) }}" data-method="DELETE" data-ask="ลบไฟล์สำรองวันที่ {{ $ui::date(date('Y-m-d H:i:s', $f['time']), 'time') }} ?" aria-label="ลบ" title="ลบ"><i class="bi bi-trash" aria-hidden="true"></i></button>
        </div>
    @empty
        <x-ui.empty icon="database" title="ยังไม่มีไฟล์สำรอง" text="กด สำรองตอนนี้ ระบบสำรองให้เองทุกครั้งก่อนอัปเดตด้วย" />
    @endforelse
</x-ui.card>

@if ($demo)
<x-ui.card title="ข้อมูลตัวอย่าง" icon="eraser" class="mt-3" id="demo">
    <p>พบ {{ collect(['leads' => 'ลีด # ราย', 'deals' => 'ดีล # ดีล', 'products' => 'สินค้า # รายการ', 'users' => 'บัญชี # บัญชี'])->filter(fn ($t, $k) => $demo[$k])->map(fn ($t, $k) => str_replace('#', $demo[$k], $t))->implode(' ') }} ลบออกก่อนเริ่มใช้จริง ข้อมูลที่ทีมเพิ่มเองไม่ถูกลบ</p>
    <form method="POST" action="{{ route('settings.demo') }}" data-once data-confirm="ลบข้อมูลตัวอย่างทั้งหมด รวมสายและดีลที่ลองบันทึกไว้ในบริษัทตัวอย่าง ระบบสำรองข้อมูลให้ก่อนลบ">@csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-eraser" aria-hidden="true"></i>ลบข้อมูลตัวอย่าง</button></form>
</x-ui.card>
@endif

<div class="ui-row c-2 mt-3">
    <x-ui.card title="โลโก้และรูปไม่อยู่ในไฟล์นี้" icon="images">
        <p class="mb-0">ไฟล์สำรองเก็บเฉพาะฐานข้อมูล โลโก้และรูปภาพระบบอยู่ใน <code>storage/app/public</code> ดาวน์โหลดได้ทาง File Manager ของโฮสต์</p>
    </x-ui.card>
    <x-ui.card title="นำข้อมูลกลับมา" icon="arrow-counterclockwise">
        <p class="mb-0">เปิด phpMyAdmin เลือกฐานข้อมูล แล้ว Import ไฟล์ .sql.gz ข้อมูลปัจจุบันจะถูกแทนที่ทั้งหมด</p>
    </x-ui.card>
    <x-ui.card title="งานตั้งเวลา" icon="clock-history">
        <x-slot:more><x-ui.pill :tone="$cron ? 'success' : 'muted'">{{ $cron ? 'cron ทำงานอยู่' : 'ทำตอนมีคนเปิดเว็บ' }}</x-ui.pill></x-slot:more>
        @if ($cron)
            <p class="mb-0">งานรายวันทำตามเวลา</p>
        @else
            <p>ใช้งานได้ปกติ ถ้าโฮสต์มี Cron Jobs ตั้งทุก 1 นาทีด้วยคำสั่งนี้</p>
            <code class="d-block text-break small">{{ $command }}</code>
        @endif
    </x-ui.card>
</div>
@endsection
