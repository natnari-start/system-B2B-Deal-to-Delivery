@extends('layouts.admin')

@section('title', 'รายงาน')

@section('content')
<x-ui.head title="รายงาน" icon="bar-chart" :sub="$team ? 'ตัวเลขทั้งทีม เลือกดูรายคนได้ พิมพ์หรือส่งออก Excel' : 'ตัวเลขของคุณ พิมพ์หรือส่งออก Excel'" />
@foreach (\App\Support\Reports::GROUPS as $g => [$label, $tint])
    <section class="dl-rep"><h2>{{ $label }}</h2><div class="grid">
        @foreach ($groups[$g] as $r)<div class="item"><a href="{{ route('reports.show', $r['key']) }}"><span class="ti tint-{{ $tint }}"><i class="bi bi-{{ $r['icon'] }}" aria-hidden="true"></i></span><span class="min-w-0"><b>{{ $r['label'] }}</b><small>{{ $r['sub'] }}</small></span></a></div>@endforeach
    </div></section>
@endforeach
@endsection
