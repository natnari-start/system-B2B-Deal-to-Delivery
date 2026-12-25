@extends('layouts.admin')

@section('title', 'ร่างคู่มือขาย')
@section('page-title', 'ร่างคู่มือขาย')
@section('no-page-head', '1')

@section('content')
@php $D = \App\Support\Ui\Ui::class; $S = \App\Models\PlaybookVersion::SECTIONS; @endphp
<x-ui.head title="ร่างคู่มือขาย" icon="pencil-square" :sub="$d ? 'แก้ต่อจากฉบับที่ '.$d->base_no.' ทีมยังเห็นฉบับที่ '.$live->no : 'ทีมใช้ฉบับที่ '.$live->no.' อยู่'">
    @if ($d)<button type="button" class="btn btn-primary" data-ux-form="#pubForm"><i class="bi bi-send-check" aria-hidden="true"></i>เผยแพร่</button><button type="button" class="btn btn-light" data-ux-post="{{ route('playbook.discard') }}" data-method="DELETE" data-ask="ทิ้งร่างนี้ใช่ไหม" data-ask-text="สิ่งที่แก้ไว้ในร่างจะหาย ฉบับที่ทีมใช้อยู่ไม่เปลี่ยน">ทิ้งร่าง</button>@endif
    <a class="btn btn-light" href="{{ route('playbook.index') }}">กลับไปที่คู่มือ</a>
</x-ui.head>
@if ($d)
<div class="ux-note {{ $names ? 't-info' : '' }}"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">@if ($names)<b>แก้แล้ว {{ count($names) }} จุด:</b> {{ implode(', ', $names) }}@else ยังเหมือนฉบับที่ {{ $live->no }} ทุกหมวด เลือกหมวดที่จะแก้ด้านล่าง @endif</span></div>
<div class="ui-row c-8-4">
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="7 หมวด" icon="journal-text">@foreach ($S as $k => [$name, $icon, $sub])@php $s = $d->sections->firstWhere('item', $k); @endphp
            <a class="dl-ch dl-src" href="{{ route('playbook.edit', $k) }}"><span class="ti tint-primary"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ $name }}</b><small>{{ number_format(mb_strlen((string) $s?->body)) }} ตัวอักษร{{ $s?->source_url ? ' · จาก Notion' : '' }}</small></span>@if (in_array('s:'.$k, $changed, true))<x-ui.pill tone="warning" icon="pencil">แก้แล้ว</x-ui.pill>@endif<i class="bi bi-chevron-right" aria-hidden="true"></i></a>@endforeach
        </x-ui.card>
        <x-ui.card title="จุดติด 8 แบบ" icon="signpost" id="blockers">@foreach (\App\Models\Deal::BLOCKERS as $k => $name)
            <a class="dl-ch dl-src" href="{{ route('playbook.blockers.edit', $k) }}"><span class="min-w-0 flex-grow-1"><b>{{ $name }}</b><small>{{ $d->blockers->firstWhere('item', $k)?->next_step }}</small></span>@if (in_array('b:'.$k, $changed, true))<x-ui.pill tone="warning" icon="pencil">แก้แล้ว</x-ui.pill>@endif<i class="bi bi-chevron-right" aria-hidden="true"></i></a>@endforeach
        </x-ui.card>
    </div>
    <div class="min-w-0 d-grid gap-3 align-content-start">@include('playbook.sources')</div>
</div>
<x-ui.modal id="pubForm" title="เผยแพร่คู่มือขาย" :action="route('playbook.publish')" :ok="'เผยแพร่ฉบับที่ '.($live->no + 1)" icon="send-check"><x-ui.field name="note" id="pb_n" label="แก้อะไรไป" max="300" wide ph="เช่น เพิ่มคำถามเรื่องงบ" /><div class="ux-note wide"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">ทีมเห็นทันที เผยแพร่แล้วแก้ฉบับนั้นไม่ได้ แผนเดิมของดีลยังเปิดฉบับเก่าได้</span></div></x-ui.modal>
@else
<div class="ui-row c-8-4"><div class="ui-card"><x-ui.empty icon="pencil-square" title="ยังไม่มีร่าง" text="เปิดร่างจากฉบับที่ใช้อยู่แล้วค่อย ๆ แก้ ทีมไม่เห็นจนกว่าจะเผยแพร่"><button type="button" class="btn btn-primary" data-ux-post="{{ route('playbook.start') }}">เริ่มแก้จากฉบับที่ {{ $live->no }}</button></x-ui.empty></div><div class="min-w-0 d-grid gap-3 align-content-start">@include('playbook.sources')</div></div>
@endif
@if ($notion)<x-ui.modal id="notionForm" title="นำเข้าจาก Notion" :action="route('playbook.import')" ok="ดึงลงร่าง" icon="download" size="lg">
    <div class="ux-note wide"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">ใส่ลิงก์หน้าของแต่ละหมวด เว้นว่างหมวดที่ไม่นำเข้า เนื้อหาในร่างของหมวดที่ใส่จะถูกแทน ถ้าดึงไม่ครบ ระบบไม่เปลี่ยนอะไรเลย</span></div>
    @foreach ($S as $k => $s)<x-ui.field :name="'link['.$k.']'" :id="'nt_'.$k" :label="$s[0]" en max="500" wide :value="$links[$k] ?? ''" ph="https://www.notion.so/..." />@endforeach
</x-ui.modal>@endif
@if ($spaces)<x-ui.modal id="copyForm" title="คัดลอกคู่มือจากพื้นที่อื่น" :action="route('playbook.copy')" ok="คัดลอกเป็นร่าง" icon="copy"><x-ui.field name="from" id="bc_f" label="พื้นที่ต้นทาง" type="select" :opts="$spaces" ph="เลือก" req="เลือกพื้นที่ต้นทาง" wide /></x-ui.modal>@endif
@endsection
