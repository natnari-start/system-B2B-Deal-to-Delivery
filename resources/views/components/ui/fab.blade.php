@props(['label', 'icon' => 'plus-lg', 'form' => null, 'href' => null])
{{-- ปุ่มเพิ่มลอยบนมือถือ (จอใหญ่ซ่อนเอง): <x-ui.fab label="เพิ่มลูกค้า" icon="person-plus" form="#custForm" /> --}}
@if ($href)<a href="{{ $href }}" class="ux-fab" aria-label="{{ $label }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></a>@else<button type="button" class="ux-fab" @if ($form) data-ux-form="{{ $form }}" @endif aria-label="{{ $label }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i><span>{{ $label }}</span></button>@endif
