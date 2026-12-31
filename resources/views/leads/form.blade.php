@extends('layouts.admin')

@section('title', $l->exists ? 'แก้ไข '.$l->company : 'เพิ่มลีด')
@section('page-title', $l->exists ? 'แก้ไข '.$l->company : 'เพิ่มลีด')
@section('no-page-head', '1')

@section('content')
@php $new = ! $l->exists; $person = $l->isPerson(); $dups = session('dups'); $tag = $new ? '' : $l->tags->pluck('name')->implode(', '); @endphp
<x-ui.head :title="$new ? ($person ? 'เพิ่มลีดบุคคล' : 'เพิ่มลีด') : 'แก้ไข '.$l->company" :icon="$person ? 'person' : 'building'" />
<form method="POST" action="{{ $new ? route('leads.store') : route('leads.update', $l) }}" class="ux-form" novalidate data-ux-draft="lead-{{ app(\App\Services\WorkspaceContext::class)->id() }}-{{ $l->id ?? ($person ? 'new-person' : 'new') }}">
    @csrf @unless ($new) @method('PUT') @endunless
    @if ($new && $person)<input type="hidden" name="lead_kind" value="person" data-no-draft>@endif
    <div class="ui-card min-w-0">
        @if ($dups)
            <div class="ux-note t-warning dl-dups" role="alert"><i class="bi bi-files" aria-hidden="true"></i><div class="grow"><b>อาจมีรายนี้อยู่แล้ว ยังไม่ได้บันทึก</b>
                <ul>@foreach ($dups as $d)<li><a href="{{ route('leads.show', $d['id']) }}" target="_blank" rel="noopener">{{ $d['company'] }}</a><small>{{ $d['why'] }} · {{ $d['owner'] ? 'ผู้ดูแล '.$d['owner'] : 'ไม่มีผู้ดูแล' }}</small></li>@endforeach</ul>
                <button type="submit" name="force" value="1" class="btn btn-sm btn-light">เป็นคนละราย บันทึกเลย</button></div></div>
        @endif
        <section class="ux-sec" id="sec1">
            <h2><span class="no">1</span>{{ $person ? 'ข้อมูลบุคคล' : 'ข้อมูลบริษัท' }}</h2>
            <div class="ux-fields">
                <x-ui.field name="company" :label="$person ? 'ชื่อบุคคล' : 'ชื่อบริษัท'" :value="$l->company" req max="160" wide />
                <x-ui.field name="phone" label="เบอร์โทรศัพท์" :value="$l->phone" max="30" ph="เช่น 02-000-0000 ต่อ 12" />
                <x-ui.field name="province" label="จังหวัดที่อยู่" :value="$l->province" max="80" ph="เช่น กรุงเทพมหานคร" />
                @if ($person)
                    <x-ui.field name="facebook_post_url" label="ลิงก์โพสต์ Facebook" :value="$l->facebook_post_url" max="500" ph="https://www.facebook.com/…" />
                    <x-ui.field name="facebook_profile_url" label="ลิงก์โปรไฟล์ Facebook" :value="$l->facebook_profile_url" max="500" ph="https://www.facebook.com/…" />
                    <x-ui.field name="line_contact" label="LINE" :value="$l->line_contact" max="255" ph="LINE ID หรือ ลิงก์ LINE" />
                @else
                    @include('partials.pick', ['name' => 'industry', 'label' => 'อุตสาหกรรม', 'value' => $new ? '' : $l->industry?->name, 'opts' => $industries, 'ph' => 'เลือก หรือพิมพ์ชื่อใหม่'])
                    <x-ui.field name="website" label="เว็บไซต์" :value="$l->website" max="190" ph="example.com" en />
                    <x-ui.field name="current_system" label="ระบบที่ใช้อยู่ตอนนี้" :value="$l->current_system" max="500" ph="เช่น จดใน Excel" />
                    <x-ui.field name="about" label="ทำธุรกิจอะไร" type="textarea" rows="3" :value="$l->about" max="3000" />
                @endif
            </div>
        </section>
        @if ($new)
        <section class="ux-sec" id="sec2">
            <h2><span class="no">2</span>ผู้ติดต่อหลัก</h2>
            <div class="ux-fields">
                <x-ui.field name="c_name" label="ชื่อ" max="120" />
                <x-ui.field name="c_title" label="ตำแหน่ง" max="120" />
                <x-ui.field name="c_phone" label="เบอร์โทร" max="30" />
                <x-ui.field name="c_email" label="อีเมล" type="email" max="120" />
                <x-ui.field name="c_got" label="ได้ข้อมูลมาอย่างไร" type="select" :opts="\App\Models\Contact::GOT" value="other" hint="หามาเองต้องแจ้งเจ้าตัวภายใน 30 วัน" />
                <x-ui.field name="c_origin" label="มาจากไหน" max="200" ph="เช่น หน้าเว็บบริษัท" />
                <x-ui.field name="c_role" label="บทบาทในการซื้อ" type="select" :opts="\App\Models\Contact::ROLES" ph="ยังไม่รู้" />
            </div>
        </section>
        @endif
        <section class="ux-sec" id="sec3">
            <h2><span class="no">{{ $new ? 3 : 2 }}</span>เตรียมก่อนโทร</h2>
            <div class="ux-fields">
                <x-ui.field name="products[]" id="f_products" label="สินค้าที่เสนอขาย" type="multi" :opts="$products" :value="$has" wide ph="เลือกจากแคตตาล็อก" />
                <x-ui.field name="commission_company" label="บริษัทผู้จ่ายคอมมิชชั่น" type="select" :opts="\App\Models\Lead::COMMISSION_COMPANIES" :value="$l->commission_company" ph="ยังไม่ระบุ" />
                <x-ui.field name="commission_type" label="รูปแบบคอมมิชชั่น" type="select" :opts="\App\Models\Lead::COMMISSION_TYPES" :value="$l->commission_type" ph="เลือกรูปแบบ" />
                <x-ui.field name="commission_value" label="คอมมิชชั่น" :value="$l->commission_value" max="13" hint="กรอกตัวเลขทศนิยมได้ 2 ตำแหน่ง เช่น 5.50 สำหรับ 5.50% หรือ 1500 สำหรับ 1,500 บาท" />
                <x-ui.field name="note" label="โน้ตฝ่ายขาย" type="textarea" rows="4" :value="$l->note" max="5000" hint="เรื่องสำคัญให้เก็บเป็นหลักฐานที่หน้าลีด จะรู้ว่ามาจากไหน" />
                <x-ui.field name="opener" label="ประโยคเปิดสาย" type="textarea" rows="2" :value="$l->opener" max="500" ph="พูดถึงเรื่องจริงของเขา แล้วถามต่อ" />
                <x-ui.field name="questions" label="คำถามที่ต้องยืนยัน" type="textarea" rows="4" :value="$l->questions" max="3000" hint="บรรทัดละ 1 คำถาม" />
            </div>
        </section>
    </div>
    <aside class="ux-sum d-grid gap-3 min-w-0">
        <div class="ui-card">
            <div class="ui-card-head"><h2><i class="bi bi-person-badge" aria-hidden="true"></i>การดูแล</h2></div>
            <div class="ux-fields dl-one">
                <x-ui.field name="status" label="สถานะ" type="select" :opts="\App\Support\Ui\Status::opts('lead')" :value="$l->status" />
                @if ($manage)<x-ui.field name="owner_id" label="ผู้ดูแล" type="select" :opts="$owners + ($l->owner_id && ! isset($owners[$l->owner_id]) ? [$l->owner_id => 'คนเดิม (ไม่อยู่ในทีมแล้ว)'] : [])" :value="$l->owner_id" ph="ไม่มีผู้ดูแล" />@endif
                <x-ui.field name="source" label="แหล่งที่มา" type="select" :opts="\App\Models\Lead::SOURCES" :value="$l->source" ph="ยังไม่ระบุ" />
                <x-ui.field name="source_note" label="รายละเอียดที่มา" :value="$l->source_note" max="200" ph="เช่น คุณเอกแนะนำ" />
                <x-ui.field name="tags" label="แท็ก" :value="$tag" max="500" hint="คั่นด้วยเครื่องหมาย ," />
                @if ($tags->isNotEmpty())<div class="ux-chips dl-tags">@foreach ($tags->take(12) as $t)<button type="button" class="ux-chip" data-tag="{{ $t }}">{{ $t }}</button>@endforeach</div>@endif
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg ux-hide-m"><i class="bi bi-check-lg" aria-hidden="true"></i>{{ $new ? 'บันทึกลีด' : 'บันทึกการแก้ไข' }}</button>
    </aside>
    <div class="ux-dock"><div><small>{{ $new ? 'เพิ่มลีด' : $l->company }}</small></div><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form>
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
