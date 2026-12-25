@props(['title', 'lead' => '', 'when' => '', 'img' => null])
{{-- แบนเนอร์หน้าหลัก: ทักทาย สรุปวันนี้หนึ่งบรรทัด ปุ่มงานหลัก และ slot side เป็นตัวเลขที่ต้องรีบดู (x-ui.tile ไม่เกิน 3) --}}
<section {{ $attributes->class(['ux-hello']) }}>
    @if ($img)<img class="bg" src="{{ $img }}" alt="" onerror="this.remove()">@endif
    <div>
        @if ($when !== '')<p class="when">{{ $when }}</p>@endif
        <h1>{{ $title }}</h1>
        @if ($lead !== '')<p class="lead">{{ $lead }}</p>@endif
        @if (trim($slot) !== '')<div class="ux-hello-cta">{{ $slot }}</div>@endif
    </div>
    @isset($side)<div class="ux-hello-side">{{ $side }}</div>@endisset
</section>
