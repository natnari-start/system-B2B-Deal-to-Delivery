@switch($type)
@case('money'){{ $v === null ? '-' : number_format($v / 100, 2) }}@break
@case('int')
@case('days'){{ $v === null ? '-' : number_format($v) }}@break
@case('date'){{ \App\Support\Ui\Ui::date($v) }}@break
@case('rate')
@case('pct'){{ $v === null ? '-' : number_format($v, 1).'%' }}@break
@default{{ $v ?? '-' }}
@endswitch
