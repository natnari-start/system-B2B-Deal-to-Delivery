{{-- กริดไอคอนของทุกเมนู แบ่งตามหมวด (แผ่นเมนูบนมือถือ) --}}
@foreach ($items as $item)
    @if (($item['key'] ?? '') === 'settings')
        @foreach (\App\Support\SettingsHub::groups() as $group)
            <section class="sb-grid-group">
                <h6>ตั้งค่า: {{ $group['label'] }}</h6>
                <div class="sb-tiles">
                    @foreach ($group['items'] as $child)
                        <a href="{{ $child['url'] }}" class="app-tile {{ $child['current'] ? 'is-active' : '' }}">
                            <span class="app-ico tile-slate"><i class="bi bi-{{ $child['icon'] }}"></i></span>
                            <span class="app-label">{{ $child['label'] }}</span>
                            @if ($child['badge'])<b class="sb-badge">{{ $child['badge'] }}</b>@endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
        @continue
    @endif
    <section class="sb-grid-group">
        <h6>{{ $item['label'] }}</h6>
        <div class="sb-tiles">
            @foreach ($item['children'] ?? [$item] as $child)
                <a href="{{ $child['url'] }}" class="app-tile {{ ! empty($child['active']) ? 'is-active' : '' }}"
                   @if (! empty($item['external'])) target="_blank" rel="noopener" @endif>
                    <span class="app-ico tile-{{ $item['tile'] ?? 'primary' }}"><i class="bi bi-{{ $child['icon'] ?? $item['icon'] }}"></i></span>
                    <span class="app-label">{{ $child['label'] }}</span>
                    @if (! empty($child['badge']))<b class="sb-badge">{{ $child['badge'] }}</b>@endif
                </a>
            @endforeach
        </div>
    </section>
@endforeach
