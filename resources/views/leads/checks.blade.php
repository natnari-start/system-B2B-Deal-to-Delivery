{{-- รายการความพร้อม only = เฉพาะข้อที่ขาด --}}
@php $at = [1 => '#sec1', 2 => null, 4 => null, 8 => '#sec3', 16 => '#sec3']; @endphp
<ul class="dl-checks">@foreach (\App\Models\Lead::CHECKS as $bit => [$name, $how])
    @php $ok = (bool) ($l->ready & $bit); $can = $can && ! $l->dnc_at; @endphp
    @continue($ok && ! empty($only))
    <li class="{{ $ok ? 'is-ok' : '' }}"><i class="bi bi-{{ $ok ? 'check-circle-fill' : 'circle' }}" aria-hidden="true"></i><span class="min-w-0"><b>{{ $name }}</b>@unless ($ok)<small>{{ $how }}</small>@endunless</span>@if (! $ok && $can && $at[$bit])<a class="btn btn-sm btn-soft" href="{{ route('leads.edit', $l) }}{{ $at[$bit] }}" aria-label="กรอก {{ $name }}">กรอก</a>@elseif (! $ok && $can)<a class="btn btn-sm btn-soft" href="{{ route('leads.show', $l) }}?open={{ $bit === 4 ? 'factForm' : 'contactForm' }}" aria-label="เพิ่ม {{ $name }}">เพิ่ม</a>@endif</li>
@endforeach</ul>
