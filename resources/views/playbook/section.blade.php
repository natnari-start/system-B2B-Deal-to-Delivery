@extends('layouts.admin')

@section('title', \App\Models\PlaybookVersion::SECTIONS[$k][0])
@section('page-title', \App\Models\PlaybookVersion::SECTIONS[$k][0])
@section('no-page-head', '1')

@section('content')
@php [$name, $icon, $sub] = \App\Models\PlaybookVersion::SECTIONS[$k]; $keys = array_keys(\App\Models\PlaybookVersion::SECTIONS); $i = array_search($k, $keys, true); $q = $v->no !== $live->no ? ['v' => $v->no] : []; @endphp
@include('playbook.old')
<div class="guide-layout">
    @include('playbook.side')
    <div class="min-w-0">
        <article class="card guide-article">
            <header class="guide-article-head"><span class="guide-ico"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><div class="min-w-0 flex-grow-1"><h1>{{ $name }}</h1><p>{{ $sub }}</p></div>@can(\App\Support\Permissions::CATALOG)@if (! $q)<button type="button" class="btn btn-soft d-print-none" data-ux-post="{{ route('playbook.start') }}"><i class="bi bi-pencil" aria-hidden="true"></i>แก้คู่มือ</button>@endif @endcan</header>
            <div class="guide-body dl-md">{!! $html ?: '<p>ยังไม่มีเนื้อหา</p>' !!}</div>
            @if ($s?->source_url)<p class="text-muted mb-0 mt-3">ต้นฉบับ <a href="{{ $s->source_url }}" target="_blank" rel="noopener noreferrer">เปิดใน Notion</a></p>@endif
        </article>
        @if ($blockers->isNotEmpty())<section class="ui-card mt-3"><div class="ui-card-head"><h2><i class="bi bi-signpost" aria-hidden="true"></i>จุดติดที่เกี่ยวกับหมวดนี้</h2></div>@foreach ($blockers as $b)<a class="dl-ch dl-src" href="{{ route('playbook.blockers', $q) }}#{{ $b->item }}"><span class="min-w-0 flex-grow-1"><b>{{ \App\Models\Deal::BLOCKERS[$b->item] ?? $b->item }}</b><small>{{ $b->next_step }}</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>@endforeach</section>@endif
        <nav class="guide-pager d-print-none" aria-label="หมวดก่อนหน้าและถัดไป">
            @if ($i > 0)<a href="{{ route('playbook.section', [$keys[$i - 1]] + $q) }}"><small><i class="bi bi-arrow-left" aria-hidden="true"></i> ก่อนหน้า</small><strong>{{ \App\Models\PlaybookVersion::SECTIONS[$keys[$i - 1]][0] }}</strong></a>@else<span></span>@endif
            @if ($i < count($keys) - 1)<a href="{{ route('playbook.section', [$keys[$i + 1]] + $q) }}" class="text-end"><small>ถัดไป <i class="bi bi-arrow-right" aria-hidden="true"></i></small><strong>{{ \App\Models\PlaybookVersion::SECTIONS[$keys[$i + 1]][0] }}</strong></a>@else<a href="{{ route('playbook.blockers', $q) }}" class="text-end"><small>ถัดไป <i class="bi bi-arrow-right" aria-hidden="true"></i></small><strong>จุดติด 8 แบบ</strong></a>@endif
        </nav>
    </div>
</div>
@endsection
