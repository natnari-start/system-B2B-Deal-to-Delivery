@extends('layouts.print')
@php $num = ['money', 'int', 'pct', 'rate', 'days']; $wide = collect($data['tables'])->max(fn ($t) => count($t['cols'])) > 7; @endphp
@section('title', $meta['label'].' '.$span)
@section('paper', $wide ? 'A4 landscape' : 'A4')
@section('margin', '10mm')
@section('body', $wide ? 'wide rep' : 'rep')
@section('bar')<b>{{ $meta['label'] }}<small>{{ $span }}</small></b><button type="button" class="go" data-print><i class="bi bi-printer" aria-hidden="true"></i>พิมพ์หรือบันทึก PDF</button><a href="{{ route('reports.show', $query) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>กลับ</a>@endsection
@section('content')
<article class="sheet">
    <h1>{{ $meta['label'] }}</h1>
    <p style="text-align:center">{{ setting('org.name', config('dealone.name')) }} · {{ $scope }} · {{ $span }}</p>
    <p class="sums">@foreach ($data['kpis'] as $k)<span>{{ $k['label'] }} <b>{{ is_int($k['num']) ? number_format($k['num']) : $k['num'] }}{{ isset($k['unit']) ? ' '.$k['unit'] : '' }}</b></span>@endforeach</p>
    @foreach ($data['tables'] as $t)
        @if (! empty($t['title']))<h2>{{ $t['title'] }}</h2>@endif
        @if (! $t['rows'])<p>{{ $t['blank'] ?? 'ไม่มีข้อมูลในช่วงนี้' }}</p>@continue @endif
        <div class="scroll"><table>
            <thead><tr><th>ที่</th>@foreach ($t['cols'] as [$label, $type])<th @class(['r' => in_array($type, $num, true)])>{{ $label }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($t['rows'] as $r)<tr><td>{{ $loop->iteration }}</td>@foreach ($t['cols'] as $k => [$label, $type])<td @class(['r' => in_array($type, $num, true), 'nw' => $type === 'date'])>@include('reports.plain', ['v' => $r[$k] ?? null])@if ($loop->first && ! empty($r['_sub']))<br><small>{{ $r['_sub'] }}</small>@endif</td>@endforeach</tr>@endforeach
            @if ($t['sum'])<tr class="sum"><td></td>@foreach ($t['cols'] as $k => [$label, $type])<td @class(['r' => in_array($type, $num, true)])><b>@if ($loop->first)รวม@elseif (isset($t['sum'][$k]))@include('reports.plain', ['v' => $t['sum'][$k]])@endif</b></td>@endforeach</tr>@endif</tbody>
        </table></div>
    @endforeach
    @if ($data['note'])<p>หมายเหตุ {{ $data['note'] }}</p>@endif
    <p class="by">พิมพ์เมื่อ {{ \App\Support\Ui\Ui::date(now(), 'time') }} โดย {{ auth()->user()->name }}</p>
</article>
@endsection
