@props(['title' => '', 'icon' => 'card-text', 'more' => null])
{{-- การ์ด: <x-ui.card title="คิวถัดไป" icon="calendar3-range"> ... <x-slot:more><a href="...">ดูทั้งหมด</a></x-slot:more></x-ui.card> --}}
<section {{ $attributes->class(['ui-card']) }}>
    @if ($title !== '')
        <div class="ui-card-head">
            <h2><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $title }}</h2>
            @if ($more)<span class="ms-auto">{{ $more }}</span>@endif
        </div>
    @endif
    {{ $slot }}
</section>
