@extends('layouts.admin')

@section('title', 'หน้าเว็บของ '.$p->name)
@section('page-title', $p->name)
@section('no-page-head', '1')

@section('content')
@php $live = $p->on_web && $p->is_active && $p->vendor->is_active && $here; $on = \App\Support\Storefront::on(); @endphp
<x-ui.head :title="$p->name" icon="globe2" :sub="$live ? ($on ? 'ลูกค้าเห็นอยู่' : 'พร้อมขึ้นเว็บ แต่หน้าเว็บยังปิดอยู่').' · 30 วัน ดู '.number_format($stat->v).' ครั้ง ขอข้อมูล '.number_format($stat->a).' ครั้ง' : 'ยังไม่ขึ้นหน้าเว็บ'"><a class="btn btn-light" href="{{ route('catalog.index') }}">กลับ</a>@if ($live)<a class="btn btn-soft" href="{{ $c['url'] }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>ดูหน้าที่ลูกค้าเห็น</a>@endif</x-ui.head>
@unless ($here)<div class="ux-note t-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow">หน้าเว็บใช้สินค้าของพื้นที่ทำงานอื่นอยู่ ตั้งไว้ก่อนได้ จะขึ้นเมื่อเจ้าของระบบเลือกพื้นที่นี้</span></div>@endunless
@unless ($p->is_active && $p->vendor->is_active)<div class="ux-note t-warning"><i class="bi bi-pause-circle" aria-hidden="true"></i><span class="grow">สินค้านี้ปิดขายอยู่ จึงไม่ขึ้นหน้าเว็บแม้เปิดสวิตช์ไว้</span></div>@endunless
<div class="ui-row c-8-4 dl-top">
    <form method="POST" action="{{ route('catalog.web.update', $p) }}" class="ux-form is-plain min-w-0" novalidate>
        @csrf @method('PUT')
        <x-ui.card title="สิ่งที่ลูกค้าเห็น" icon="eye"><div class="ux-fields">
            <x-ui.field name="on_web" label="แสดงบนหน้าเว็บ" type="switch" :value="$p->on_web ? 1 : 0" hint="ปิดไว้ลูกค้าไม่เห็น ทีมยังใช้ในลีดได้ตามปกติ" wide />
            <x-ui.field name="web_pin" label="สินค้าแนะนำ" type="switch" :value="$p->web_pin ? 1 : 0" hint="ขึ้นก่อนรายการอื่น มีรูปแล้วได้แสดงใหญ่บนหน้าแรก สูงสุด 3 รายการ" wide />
            <x-ui.field name="web_teaser" label="ประโยคสั้นบนการ์ด" :value="$p->web_teaser" max="200" ph="เช่น รับจองคิวผ่านมือถือ ลูกค้าไม่ต้องยืนรอ" hint="เว้นว่างใช้ต้นข้อความของช่องทำอะไรได้" wide />
            <x-ui.field name="web_points" label="จุดเด่น" type="textarea" rows="4" :value="$p->web_points" max="2000" hint="บรรทัดละ 1 ข้อ" wide />
            <x-ui.field name="detail" label="ทำอะไรได้" type="textarea" rows="5" :value="$p->detail" max="3000" hint="ใช้ร่วมกับหน้าแคตตาล็อกของทีม อย่าใส่เรื่องภายใน" wide />
            <x-ui.field name="fit" label="เหมาะกับใคร" type="textarea" rows="3" :value="$p->fit" max="2000" wide />
            <x-ui.field name="price_text" label="ราคาที่บอกลูกค้าได้" :value="$p->price_text" max="120" hint="เว้นว่างขึ้นว่า สอบถามราคา" />
        </div><div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึก</button></div></x-ui.card>
    </form>
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="รูปสินค้า" icon="images" id="photos">
            @if ($p->photos->isEmpty())<p class="text-muted">ยังไม่มีรูป หน้าเว็บใช้พื้นสีของหมวดแทน รูปจริงช่วยให้ลูกค้าเชื่อใจกว่ามาก</p>@endif
            <div class="dl-pics">@foreach ($p->photos as $x)<figure><img src="{{ public_file($x->thumb) }}" alt="รูปที่ {{ $loop->iteration }}">@if ($loop->first)<x-ui.pill tone="info">รูปหลัก</x-ui.pill>@else<button type="button" class="btn btn-sm btn-light" data-ux-post="{{ route('catalog.web.cover', [$p, $x]) }}">ตั้งเป็นรูปหลัก</button>@endif<button type="button" class="btn btn-sm btn-light btn-icon del" data-ux-post="{{ route('catalog.web.photo.drop', [$p, $x]) }}" data-method="DELETE" data-ask="ลบรูปนี้ใช่ไหม" aria-label="ลบรูปที่ {{ $loop->iteration }}"><i class="bi bi-trash3" aria-hidden="true"></i></button></figure>@endforeach</div>
            @if ($p->photos->count() < $max)<form method="POST" action="{{ route('catalog.web.photos', $p) }}" enctype="multipart/form-data" class="ux-form is-plain mt-3" novalidate>@csrf<div class="ux-fields"><x-ui.field name="photos[]" label="เพิ่มรูป" type="file" many accept="image/png,image/jpeg,image/webp" hint="แนวนอน 1600 x 1200 เลือกได้หลายรูป รวมไม่เกิน {{ $max }} รูป" /></div>@error('photos')<p class="text-danger">{{ $message }}</p>@enderror @error('photos.*')<p class="text-danger">{{ $message }}</p>@enderror<div class="text-end mt-2"><button type="submit" class="btn btn-soft">อัปโหลดรูป</button></div></form>@endif
        </x-ui.card>
        <x-ui.card title="ลูกค้าไม่เห็น" icon="eye-slash"><ul class="ui-kv mb-0"><li><span>โน้ตภายใน</span><b>{{ $p->note ? 'มี ไม่ขึ้นเว็บ' : 'ไม่มี' }}</b></li><li><span>ผู้ให้บริการ</span><b>ไม่ขึ้นเว็บ</b></li><li><span>บริษัทเจ้าของ</span><b>{{ setting('web.vendor') === '1' ? 'แสดงอยู่' : 'ไม่ขึ้นเว็บ' }}</b></li></ul></x-ui.card>
    </div>
</div>
@endsection
