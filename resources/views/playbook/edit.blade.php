@extends('layouts.admin')

@section('title', 'แก้หมวด')
@section('page-title', 'แก้หมวด')
@section('no-page-head', '1')

@section('content')
@php [$name, $icon] = \App\Models\PlaybookVersion::SECTIONS[$k]; @endphp
<x-ui.head :title="$name" :icon="$icon" sub="แก้ในร่าง ทีมยังไม่เห็น"><a class="btn btn-light" href="{{ route('playbook.draft') }}">ยกเลิก</a></x-ui.head>
@if ($theirs)<div class="ux-note t-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow"><b>ยังไม่ได้บันทึก มีคนแก้หมวดนี้ไปก่อน</b> ข้อความของคุณยังอยู่ในช่อง เทียบกับของล่าสุดด้านล่าง แล้วกดบันทึกอีกครั้ง</span></div>@endif
<form method="POST" action="{{ route('playbook.update', $k) }}" class="ux-form is-plain" id="mdForm" novalidate data-preview="{{ route('playbook.preview') }}">
    @csrf @method('PUT')<input type="hidden" name="rev" value="{{ $s->rev }}">
    <div class="dl-ed">
        <div class="ui-card min-w-0">
            <div class="dl-ed-bar" role="toolbar" aria-label="จัดรูปแบบ"><button type="button" class="btn btn-sm btn-light" data-md="h">หัวข้อ</button><button type="button" class="btn btn-sm btn-light" data-md="b"><b>หนา</b></button><button type="button" class="btn btn-sm btn-light" data-md="ul">รายการ</button><button type="button" class="btn btn-sm btn-light" data-md="ol">ลำดับ</button><button type="button" class="btn btn-sm btn-light" data-md="q">คำพูด</button></div>
            <x-ui.field name="body" label="เนื้อหา" type="textarea" rows="26" :value="$s->body" :max="\App\Services\Playbook\Playbook::CHARS" req />
        </div>
        <div class="ui-card min-w-0"><div class="ui-card-head"><h2><i class="bi bi-eye" aria-hidden="true"></i>ตัวอย่าง</h2></div><div class="guide-body dl-md" id="mdView" aria-live="polite">{!! \App\Services\Playbook\Markdown::html((string) old('body', $s->body)) !!}</div></div>
    </div>
    <div class="ux-hide-m mt-3"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกลงร่าง</button></div>
    <div class="ux-dock"><div><small>{{ $name }}</small></div><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form>
@if ($theirs)<x-ui.card title="ของล่าสุดในร่าง" icon="people" class="mt-3"><textarea class="form-control" rows="16" readonly aria-label="ของล่าสุดในร่าง">{{ $theirs->body }}</textarea></x-ui.card>@endif
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
