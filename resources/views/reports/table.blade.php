@php $ui = \App\Support\Ui\Ui::class; $first = array_key_first($t['cols']); $num = ['money', 'int', 'pct', 'rate', 'days']; @endphp
<div class="table-responsive"><table class="table ui-table dl-rt">
    <thead><tr>@foreach ($t['cols'] as $k => [$label, $type])@php $c = in_array($type, $num, true) ? 'text-end' : ''; @endphp
        @if ($sortable)<x-ui.th :sort="$k" :class="$c">{{ $label }}</x-ui.th>@else<th class="{{ $c }}">{{ $label }}</th>@endif
    @endforeach</tr></thead>
    <tbody>@foreach ($t['rows'] as $r)<tr @if (! empty($r["_url"]))data-id="{{ $loop->index }}" data-href="{{ $r['_url'] }}" tabindex="0"@endif>
        @foreach ($t['cols'] as $k => [$label, $type])
            @if ($k === $first)<td data-m="lead"><span class="t-main">{{ $r[$k] }}</span>@if (! empty($r['_sub']))<span class="t-sub">{{ $r['_sub'] }}</span>@endif</td>
            @else<td @class(['text-end num' => in_array($type, $num, true), 'fw-bold' => $k === ($t['end'] ?? null)]) data-l="{{ $label }}">@include('reports.cell', ['v' => $r[$k] ?? null])</td>@endif
        @endforeach
    </tr>@endforeach</tbody>
    @if ($t['sum'])<tfoot><tr>@foreach ($t['cols'] as $k => [$label, $type])@if ($k === $first)<td data-m="lead"><b>รวม{{ $more ?? '' }}</b></td>@else<td @class(['text-end num' => in_array($type, $num, true), 'is-blank' => ! isset($t['sum'][$k])]) data-l="{{ $label }}">@isset($t['sum'][$k])<b>@include('reports.cell', ['v' => $t['sum'][$k]])</b>@endisset</td>@endif @endforeach</tr></tfoot>@endif
</table></div>
