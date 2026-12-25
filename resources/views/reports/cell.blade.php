@switch($type)
@case('money')@if ($v === null)<span class="text-muted">-</span>@else<span @class(['text-danger' => $v < 0])>{{ \App\Support\Money::show($v) }}</span>@endif @break
@case('int'){{ $v === null ? '-' : number_format($v) }}@break
@case('days'){{ $v === null ? '-' : number_format($v).' วัน' }}@break
@case('date'){{ \App\Support\Ui\Ui::date($v) }}@break
@case('rate'){{ $v === null ? '-' : number_format($v, 1).'%' }}@break
@case('pct')@if ($v === null)<span class="text-muted">-</span>@else<span class="{{ $v < 0 ? 'text-danger' : 'text-success' }}">{{ ($v > 0 ? '+' : '').number_format($v, 1) }}%</span>@endif @break
@default{{ $v ?? '-' }}
@endswitch
