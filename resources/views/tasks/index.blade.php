@extends('layouts.admin')

@section('title', 'ปฏิทิน')

@section('content')
@php
    $D = \App\Support\Ui\Ui::class; $T = \App\Models\Activity::TYPES; $me = auth()->id(); $W = ['จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.', 'อา.'];
    $filters = [...($team ? [['name' => 'who', 'label' => 'ของใคร', 'all' => 'ของฉัน', 'opts' => ['all' => 'ทั้งทีม', 'none' => 'ยังไม่มีผู้รับผิดชอบ'] + array_diff_key($people, [$me => 1])]] : []), ['name' => 'type', 'label' => 'ชนิดงาน', 'opts' => array_map(fn ($t) => $t[0], $T)], ['name' => 'status', 'label' => 'สถานะ', 'opts' => \App\Support\Ui\Status::opts('task')]];
    $many = $team && $D::q('who') !== ''; $step = $view === 'month' ? 'month' : 'week';
@endphp
<x-ui.head title="ปฏิทิน" icon="calendar3" sub="งานของฉันและงานที่ลูกค้านัดไว้"><a class="btn btn-light" href="{{ route('account') }}#calendar"><i class="bi bi-phone" aria-hidden="true"></i>เชื่อมปฏิทินมือถือ</a><a class="btn btn-primary ux-hide-m" href="{{ route('tasks.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มงาน</a></x-ui.head>
<x-ui.list key="tasks" unit="งาน">
    <x-slot:kpis><x-ui.kpis :items="[['label' => 'เลยกำหนด', 'num' => $n['late'], 'unit' => 'งาน', 'icon' => 'calendar-x', 'tint' => 'danger'], ['label' => 'วันนี้', 'num' => $n['today'], 'unit' => 'งาน', 'icon' => 'calendar-check', 'lead' => true], ['label' => 'ใน 7 วัน', 'num' => $n['week'], 'unit' => 'งาน', 'icon' => 'calendar-week', 'tint' => 'info'], ['label' => 'ทำเสร็จสัปดาห์นี้', 'num' => $n['done'], 'unit' => 'งาน', 'icon' => 'check-circle', 'tint' => 'success']]" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter :search="false" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="dl-cal-bar"><div class="dl-sts">@foreach (['list' => ['รายการ', 'list-ul'], 'week' => ['สัปดาห์', 'calendar-week'], 'month' => ['เดือน', 'calendar3']] as $k => $v)<a class="ux-chip {{ $view === $k ? 'is-on' : '' }}" href="{{ $D::url(['view' => $k === 'list' ? null : $k, 'd' => $k === 'list' ? null : ($D::q('d') ?: null)]) }}" @if ($view === $k) aria-current="true" @endif><i class="bi bi-{{ $v[1] }}" aria-hidden="true"></i>{{ $v[0] }}</a>@endforeach</div>
        @if ($view !== 'list')<div class="dl-cal-nav"><a class="btn btn-light btn-icon" href="{{ $D::url(['d' => ($step === 'month' ? $day->copy()->startOfMonth()->subMonth() : $day->copy()->subWeek())->toDateString()]) }}" aria-label="ก่อนหน้า"><i class="bi bi-chevron-left" aria-hidden="true"></i></a><b>{{ $view === 'month' ? \Illuminate\Support\Str::after($D::date($day->copy()->startOfMonth(), 'full'), ' ') : $D::date($from).' - '.$D::date($to->copy()->subDay()) }}</b><a class="btn btn-light btn-icon" href="{{ $D::url(['d' => ($step === 'month' ? $day->copy()->startOfMonth()->addMonth() : $day->copy()->addWeek())->toDateString()]) }}" aria-label="ถัดไป"><i class="bi bi-chevron-right" aria-hidden="true"></i></a><a class="btn btn-light" href="{{ $D::url(['d' => null]) }}">วันนี้</a></div>
        @elseif ($D::q('d') !== '')<a class="btn btn-light" href="{{ $D::url(['d' => null]) }}">ดูทุกวัน</a>@endif</div>
    @if ($view === 'list')
        @forelse ($groups as [$label, $tone, $rows])
            <section class="ui-card dl-tg"><div class="dl-tg-h"><h2><x-ui.pill :tone="$tone">{{ $label }}</x-ui.pill></h2><span>{{ $rows->count() }} งาน</span></div>
                @forelse ($rows as $a)@include('tasks.row', ['who' => $many, 'day' => ! in_array($label, ['วันนี้', 'พรุ่งนี้'], true) && $D::q('d') === ''])@empty<p class="text-muted mb-0">วันนี้ไม่มีงาน</p>@endforelse</section>
        @empty
            <div class="ui-card"><x-ui.empty icon="calendar-check" :title="$D::q('type').$D::q('status').$D::q('who') !== '' ? 'ไม่พบงานตามที่กรอง' : 'ไม่มีงานค้าง'" text="นัดจากการโทร อีเมล และแผนของดีลขึ้นที่นี่เอง หรือกดเพิ่มงาน"><a class="btn btn-primary" href="{{ route('tasks.create') }}">เพิ่มงาน</a></x-ui.empty></div>
        @endforelse
    @else
        <div class="ui-card dl-cal is-{{ $view }}">
            @if ($view === 'month')<div class="dl-cal-w" aria-hidden="true">@foreach ($W as $w)<span>{{ $w }}</span>@endforeach</div>@endif
            <div class="dl-cal-g">@for ($x = $from->copy(); $x->lt($to); $x->addDay())
                @php $k = $x->toDateString(); $rows = $days->get($k, collect()); $cap = $view === 'month' ? 3 : 99; @endphp
                <div class="dl-day {{ $x->isToday() ? 'is-today' : '' }} {{ $view === 'month' && $x->month !== $day->month ? 'is-out' : '' }} {{ $rows->isEmpty() ? 'is-empty' : '' }}">
                    <a class="no" href="{{ $D::url(['view' => null, 'd' => $k]) }}" aria-label="{{ $D::date($x, 'full') }} {{ $rows->count() }} งาน">@if ($view === 'week')<span>{{ $W[$x->dayOfWeekIso - 1] }}</span>@endif<b>{{ $x->day }}</b>@if ($view === 'month' && $rows->isNotEmpty())<em>{{ $rows->count() }}</em>@endif</a>
                    @foreach ($rows->take($cap) as $a)<a class="ev {{ $a->isOpen() ? ($a->late() ? 'is-late' : ($a->kind === 'agreed' ? 'is-agreed' : '')) : 'is-off' }}" href="{{ route('tasks.show', $a) }}" title="{{ $a->title }}{{ $a->lead ? ' '.$a->lead->company : '' }}">@if ($a->has_time)<b>{{ $a->starts_at->format('H:i') }}</b> @endif{{ $a->title }}@if ($view === 'week')<small>{{ $a->lead?->company ?? 'งานภายใน' }}@if ($many) · {{ $a->assignee?->name ?? '-' }}@endif</small>@endif</a>@endforeach
                    @if ($rows->count() > $cap)<a class="more" href="{{ $D::url(['view' => null, 'd' => $k]) }}">อีก {{ $rows->count() - $cap }} งาน</a>@endif
                </div>@endfor</div>
            <p class="dl-cal-k"><span class="is-agreed">ลูกค้าตกลง</span><span>แผนทีม</span><span class="is-late">เลยกำหนด</span><span class="is-off">ปิดแล้ว</span></p>
        </div>
    @endif
</x-ui.list>
<x-ui.fab label="เพิ่มงาน" icon="plus-lg" :href="route('tasks.create')" />
@endsection
