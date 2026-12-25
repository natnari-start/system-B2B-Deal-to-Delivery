@extends('layouts.admin')

@section('title', 'รายการตัวเลือก')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; @endphp
<x-ui.head title="รายการตัวเลือก" icon="tags" sub="ใช้เฉพาะพื้นที่ทำงานนี้ พิมพ์ชื่อใหม่ตอนเพิ่มลีดก็มาอยู่ที่นี่เอง" />
<div class="ui-row c-3e">
    @foreach ($kinds as $k => [$class, $label, $icon, $about])
        <x-ui.card :title="$label" :icon="$icon">
            <x-slot:more><button type="button" class="btn btn-sm btn-soft" data-ux-form="#listForm" data-title="เพิ่ม{{ $label }}" data-action="{{ route('settings.lists.store', $k) }}" aria-label="เพิ่ม{{ $label }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่ม</button></x-slot:more>
            <p class="text-muted small">{{ $about }}</p>
            @forelse ($rows[$k] as $r)
                @php $c = (int) ($n[$k][$r->id] ?? 0); @endphp
                <div class="dl-ch"><span class="min-w-0 flex-grow-1"><b>{{ $r->name }}</b><small>{{ $c ? 'ใช้อยู่ '.$c.' '.($k === 'category' ? 'สินค้า' : 'ลีด') : 'ยังไม่ได้ใช้' }}</small></span>
                    <button type="button" class="btn btn-light btn-icon" data-ux-form="#listForm" data-title="แก้ไข{{ $label }}" data-action="{{ route('settings.lists.update', [$k, $r->id]) }}" data-method="PUT" data-values="{{ $ui::json(['name' => $r->name]) }}" aria-label="แก้ไข {{ $r->name }}"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-light btn-icon" data-ux-post="{{ route('settings.lists.destroy', [$k, $r->id]) }}" data-method="DELETE" data-ask="ลบ {{ $r->name }} ใช่ไหม{{ $c && $k !== 'industry' ? ' จะหายจาก '.$c.' รายการที่ใช้อยู่' : '' }}" aria-label="ลบ {{ $r->name }}"><i class="bi bi-trash3" aria-hidden="true"></i></button></div>
            @empty
                <x-ui.empty :icon="$icon" :title="'ยังไม่มี'.$label" />
            @endforelse
        </x-ui.card>
    @endforeach
</div>
<x-ui.modal id="listForm" title="เพิ่ม" action="#"><x-ui.field name="name" id="ls_n" label="ชื่อ" req max="80" wide /></x-ui.modal>
@endsection
