@extends('layouts.admin')

@section('title', 'จุดติด 8 แบบ')
@section('page-title', 'จุดติด 8 แบบ')
@section('no-page-head', '1')

@section('content')
@php $T = \App\Models\Activity::TYPES; $q = $v->no !== $live->no ? ['v' => $v->no] : []; @endphp
@include('playbook.old')
<div class="guide-layout">
    @include('playbook.side')
    <div class="min-w-0 d-grid gap-3">
        <article class="card guide-article dl-bk-h"><header class="guide-article-head flex-nowrap mb-0 pb-0 border-0"><span class="guide-ico"><i class="bi bi-signpost" aria-hidden="true"></i></span><div class="min-w-0"><h1>จุดติด 8 แบบ</h1><p>เลือกจุดติดในแผนของดีล แล้วกดใช้แนวทางจากคู่มือ ข้อความชุดนี้จะเติมลงแผนให้</p></div></header></article>
        @foreach (\App\Models\Deal::BLOCKERS as $k => $name)@php $b = $v->blockers->firstWhere('item', $k); @endphp @if ($b)
        <section class="ui-card dl-bk" id="{{ $k }}"><h2>{{ $name }}</h2><p class="dl-pre">{{ $b->approach }}</p>
            @if ($b->questionList())<h3 class="dl-h">คำถามที่ใช้ได้</h3><ul class="dl-qs">@foreach ($b->questionList() as $x)<li><i class="bi bi-question-circle" aria-hidden="true"></i>{{ $x }}</li>@endforeach</ul>@endif
            <ul class="ui-kv mt-3 mb-0"><li><span>งานถัดไป</span><b>{{ $b->next_step }}</b></li><li><span>ชนิดงาน</span><b>{{ $T[$b->next_type][0] ?? '-' }}</b></li><li><span>ทบทวน</span><b>{{ $b->days ? 'ใน '.$b->days.' วัน' : 'วันนี้' }}</b></li><li><span>อ่านต่อ</span><b><a href="{{ route('playbook.section', [\App\Models\PlaybookVersion::BLOCKER[$k]] + $q) }}">{{ \App\Models\PlaybookVersion::SECTIONS[\App\Models\PlaybookVersion::BLOCKER[$k]][0] }}</a></b></li></ul>
        </section>@endif @endforeach
    </div>
</div>
@endsection
