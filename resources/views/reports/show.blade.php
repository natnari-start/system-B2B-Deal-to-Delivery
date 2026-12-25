@extends('layouts.admin')

@section('title', $meta['label'])
@section('page-title', $meta['label'])
@section('no-page-head', '1')

@section('content')
@php
    $filters = $meta['range'] === 'now' ? [] : [['name' => 'from', 'label' => 'ตั้งแต่วันที่', 'type' => 'date'], ['name' => 'to', 'label' => 'ถึงวันที่', 'type' => 'date']];
    if ($team) { $filters[] = ['name' => 'who', 'label' => $report === 'activity' ? 'คนที่ทำ' : 'ผู้ดูแล', 'opts' => $people, 'all' => 'ทั้งทีม']; }
@endphp
<x-ui.head :title="$meta['label']" :icon="$meta['icon']" :sub="$meta['sub']" />
<x-ui.list :key="'report-'.$report" unit="รายการ">
    @if ($filters)<x-slot:filter><x-ui.filter :search="false" :fields="$filters" :cols="false" /></x-slot:filter> @endif
    <x-slot:chips>
        @foreach ($presets as $p)<a class="ux-chip {{ $p['on'] ? 'is-on' : '' }}" href="{{ $p['url'] }}" @if ($p['on']) aria-current="true" @endif>{{ $p['label'] }}</a>@endforeach
        <span class="dl-rep-out"><a class="btn btn-light" href="{{ route('reports.export', $query) }}" download><i class="bi bi-file-earmark-excel" aria-hidden="true"></i>Excel</a><a class="btn btn-soft" href="{{ route('reports.print', $query) }}" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i>พิมพ์</a></span>
    </x-slot:chips>
    <p class="dl-rep-span">{{ $span }} · {{ $scope }}</p>
    @if ($data['kpis'])<x-ui.kpis class="mb-3" :items="$data['kpis']" />@endif
    @if ($c = $data['chart'])<x-ui.card :title="$c['title']" icon="bar-chart" class="mb-3"><x-ui.chart :type="$c['type']" :labels="$c['labels'] ?? []" :series="$c['series'] ?? []" :items="$c['items'] ?? []" :unit="$c['unit']" /></x-ui.card>@endif
    @foreach ($data['tables'] as $i => $t)
        <div class="ui-table-wrap mb-3">
            @if (! empty($t['title']))<div class="ui-card-head"><h2>{{ $t['title'] }}</h2></div>@endif
            @if ($t['rows'])
                @include('reports.table', ['t' => $t, 'sortable' => $i === 0, 'more' => $i === 0 && isset($data['page']) ? 'ทุกหน้า '.number_format($data['page']->total()).' รายการ' : ''])
                @if ($i === 0 && isset($data['page']))<x-ui.pager :page="$data['page']" :sizes="[20, 50, 100]" />@endif
            @else
                <x-ui.empty :icon="$meta['icon']" :title="$t['blank'] ?? 'ไม่มีข้อมูลในช่วงนี้'" :text="$i === 0 && $presets ? 'ลองเลือกช่วงวันที่อื่น' : ''" />
            @endif
        </div>
    @endforeach
    @if ($data['note'])<div class="ux-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">{{ $data['note'] }}</span></div>@endif
</x-ui.list>
@endsection
