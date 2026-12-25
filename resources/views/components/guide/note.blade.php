@props(['type' => 'tip'])
@php [$i, $l] = ['tip' => ['lightbulb', 'แนะนำ'], 'warn' => ['exclamation-triangle', 'ข้อควรระวัง'], 'info' => ['info-circle', 'ข้อมูลเพิ่มเติม']][$type]; @endphp
<div class="guide-note is-{{ $type }}"><i class="bi bi-{{ $i }}" aria-hidden="true"></i><div><strong class="visually-hidden">{{ $l }} </strong>{{ $slot }}</div></div>
