@props(['label', 'n', 'icon' => 'clock', 'sub' => '', 'href' => '#'])
{{-- ช่องตัวเลขในแบนเนอร์หน้าหลัก กดไปหน้าที่กรองไว้แล้ว --}}
<a class="ux-hello-tile" href="{{ $href }}"><span class="ti"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><span><b>{{ $label }}</b><small>{{ $sub }}</small></span><span class="n">{{ $n }}</span></a>
