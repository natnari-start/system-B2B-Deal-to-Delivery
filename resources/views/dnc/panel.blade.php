@php $ui = \App\Support\Ui\Ui::class; $K = \App\Services\DoNotContact::KINDS; $n = $e->counts(); @endphp
<div class="ui-panel-head"><x-ui.av :name="$e->label" class="lg" /><div class="min-w-0"><h3>{{ $e->label }}</h3>@if ($e->lifted_at)<x-ui.pill tone="muted" icon="arrow-counterclockwise">ยกเลิกแล้ว</x-ui.pill>@else<x-ui.pill tone="danger" icon="slash-circle">ห้ามติดต่อ</x-ui.pill>@endif</div></div>
<x-ui.facts :items="['เหตุผล' => \App\Models\DncEvent::REASONS[$e->reason], 'ตั้งโดย' => $e->created_name, 'เมื่อ' => $ui::date($e->created_at, 'time'), 'ปิดไว้' => $n ? implode(', ', array_map(fn ($k, $c) => $K[$k].' '.$c, array_keys($n), $n)) : null]" />
@if ($e->note)<h4>รายละเอียด</h4><p class="dl-pre">{{ $e->note }}</p>@endif
@if ($e->lifted_at)<h4>ยกเลิกโดย {{ $e->lifted_name }}</h4><p class="text-muted small mb-1">{{ $ui::date($e->lifted_at, 'time') }}</p><p class="dl-pre">{{ $e->lift_reason }}</p><p class="dl-pre">หลักฐาน: {{ $e->lift_proof }}</p>@endif
<div class="ui-panel-actions">@if ($e->lead && ! $e->lead->trashed())<a class="btn btn-soft" href="{{ route('leads.show', $e->lead) }}">เปิดหน้าลีด</a>@endif
@if (! $e->lifted_at && Gate::allows(\App\Support\Permissions::MANAGE))<button type="button" class="btn btn-light" data-ux-form="#liftForm" data-action="{{ route('dnc.lift', $e) }}">ยกเลิกห้ามติดต่อ</button>@endif</div>
