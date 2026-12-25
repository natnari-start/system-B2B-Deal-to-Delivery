@extends('layouts.admin')

@section('title', $e->subject ?: 'อีเมล')
@section('page-title', $e->subject ?: 'อีเมล')
@section('no-page-head', '1')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $see = Gate::allows(\App\Support\Permissions::MANAGE) || (! $l->dnc_at && ! $e->contact?->is_blocked); $ready = $e->items->where('kind', 'ready'); @endphp
<x-ui.head :title="$e->subject ?: 'ยังไม่มีหัวเรื่อง'" icon="envelope" :sub="$l->company"><a class="btn btn-light" href="{{ route('leads.show', $l) }}">กลับไปที่ลีด</a></x-ui.head>
@if ($e->voided_at)<div class="ux-note t-warning"><i class="bi bi-x-circle" aria-hidden="true"></i><span class="grow">ยกเลิกบันทึกแล้ว: {{ $e->void_note }}</span></div>@endif
@if ($e->status === 'draft' && $l->dnc_at)<div class="ux-note t-danger"><i class="bi bi-slash-circle" aria-hidden="true"></i><span class="grow">รายนี้ห้ามติดต่อ ร่างนี้ส่งไม่ได้</span></div>@endif
<div class="ui-row c-8-4">
    <x-ui.card title="ข้อความ" icon="file-text"><x-slot:more><x-ui.pill map="email" :status="$e->status" /></x-slot:more><p class="dl-pre mb-0">{{ $e->body }}</p>
        @if ($ready->isNotEmpty())<h3 class="dl-h">เอกสาร</h3><ul class="dl-qs">@foreach ($ready as $i)<li><i class="bi bi-{{ $i->url ? 'link-45deg' : 'paperclip' }}" aria-hidden="true"></i>@if ($i->url)<a href="{{ $i->url }}" target="_blank" rel="noopener noreferrer">{{ $i->label }}</a>@else<a href="{{ route('emails.file', [$e, $i]) }}">{{ $i->label }}</a>@endif</li>@endforeach</ul>@endif</x-ui.card>
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="รายละเอียด" icon="info-circle"><ul class="ui-kv mb-0"><li><span>ถึง</span><b class="text-break">{{ $e->to_name ?? '-' }}@if ($see && $e->to_email)<br><small>{{ $e->to_email }}</small>@endif</b></li>@if ($e->sent_at)<li><span>ส่งเมื่อ</span><b>{{ $ui::date($e->sent_at, 'time') }}</b></li><li><span>ส่งโดย</span><b>{{ $e->sender?->name ?? '-' }}</b></li><li><span>ส่งจาก</span><b>{{ $e->sent_via === 'system' ? 'ระบบนี้' : 'โปรแกรมอื่น' }}</b></li>@endif @if ($e->follow_on)<li><span>ติดตาม</span><b>{{ $ui::date($e->follow_on) }}</b></li>@endif @if ($e->next_step)<li><span>ถัดไป</span><b>{{ $e->next_step }}</b></li>@endif</ul>
            @if ($can && $e->status === 'sent' && $e->sent_via === 'self' && ! $e->voided_at)<button type="button" class="btn btn-light w-100 mt-3" data-ux-form="#mailVoid">บันทึกผิด ยกเลิก</button>@endif</x-ui.card>
        @if ($e->call)<x-ui.card title="สายต้นทาง" icon="telephone">@include('calls.row', ['c' => $e->call->load('user'), 'can' => false])</x-ui.card>@endif
    </div>
</div>
@if ($can && $e->sent_via === 'self' && ! $e->voided_at)<x-ui.modal id="mailVoid" title="ยกเลิกบันทึกอีเมล" :action="route('emails.void', $e)" ok="ยกเลิกบันทึก"><x-ui.field name="note" id="mv_n" label="เหตุผล" req max="300" wide /></x-ui.modal>@endif
@endsection
