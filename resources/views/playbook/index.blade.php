@extends('layouts.admin')

@section('title', 'คู่มือขาย')

@section('content')
@php $D = \App\Support\Ui\Ui::class; $S = \App\Models\PlaybookVersion::SECTIONS; $old = $v->no !== $live->no ? ['v' => $v->no] : []; @endphp
<x-ui.head title="คู่มือขาย" icon="journal-bookmark" :sub="'ฉบับที่ '.$v->no.' เผยแพร่ '.$D::date($v->published_at, 'long')">
    <a class="btn btn-light" href="{{ route('playbook.versions') }}"><i class="bi bi-clock-history" aria-hidden="true"></i>ฉบับก่อนหน้า</a>
    @if ($edit)@if ($draft)<a class="btn btn-primary" href="{{ route('playbook.draft') }}"><i class="bi bi-pencil" aria-hidden="true"></i>เปิดร่าง</a>@else<button type="button" class="btn btn-primary" data-ux-post="{{ route('playbook.start') }}"><i class="bi bi-pencil" aria-hidden="true"></i>แก้คู่มือ</button>@endif @endif
</x-ui.head>
@include('playbook.old')
@if ($draft && ! $old)<div class="ux-note t-info"><i class="bi bi-pencil-square" aria-hidden="true"></i><span class="grow"><b>มีร่างที่ยังไม่เผยแพร่</b> เริ่มโดย {{ $draft->author?->name ?? 'ระบบ' }} {{ $D::date($draft->created_at, 'time') }} ทีมยังเห็นฉบับที่ {{ $live->no }}</span></div>@endif
<section class="dl-rep"><h2>เส้นทางการขาย 7 หมวด</h2><ol class="dl-book">@foreach ($S as $k => [$name, $icon, $sub])
    <li><a href="{{ route('playbook.section', [$k] + $old) }}"><span class="ti tint-primary"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><span class="min-w-0"><b>{{ $loop->iteration }}. {{ $name }}</b><small>{{ $sub }}</small><span class="tx">{{ $body[$k] ?? 'ยังไม่มีเนื้อหา' }}</span></span></a></li>
@endforeach</ol></section>
<section class="dl-rep"><div class="dl-rep-h"><h2>ติดตรงไหน เปิดตรงนั้น</h2><a href="{{ route('playbook.blockers', $old) }}">ดูทั้งหมด<i class="bi bi-chevron-right" aria-hidden="true"></i></a></div>
    <div class="grid">@foreach (\App\Models\Deal::BLOCKERS as $k => $name)@php $b = $v->blockers->firstWhere('item', $k); @endphp @if ($b)<div class="item"><a class="pe-3" href="{{ route('playbook.blockers', $old) }}#{{ $k }}"><span class="ti tint-warning"><i class="bi bi-signpost" aria-hidden="true"></i></span><span class="min-w-0"><b>{{ $name }}</b><small>{{ $b->next_step }}</small></span></a></div>@endif @endforeach</div>
</section>
@endsection
