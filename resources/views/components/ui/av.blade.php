@props(['name' => '-', 'photo' => null])
{{-- รูปคน ไม่มีรูปหรือรูปหายใช้ตัวอักษรแรก: <x-ui.av :name="$u->name" :photo="$u->photo_url" class="lg" /> --}}
<span {{ $attributes->class(['ui-av', 'has-photo' => (bool) $photo]) }} style="background:{{ \App\Support\Ui\Ui::hue($name) }}">{{ \App\Support\Ui\Ui::initial($name) }}@if ($photo)<img src="{{ $photo }}" alt="" loading="lazy" onerror="this.remove()">@endif</span>
