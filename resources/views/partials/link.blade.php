{{-- ลิงก์ที่แสดงครั้งเดียวหลังสร้าง: คำเชิญ หรือตั้งรหัสผ่าน --}}
@if ($l = session('link'))
    <x-ui.card :title="$l['title']" icon="link-45deg" class="mb-3 dl-link">
        @if ($l['error'])<p class="text-danger mb-2">{{ $l['error'] }} ส่งลิงก์นี้เองแทนได้</p>@endif
        <div class="dl-copy"><input class="form-control" readonly value="{{ $l['url'] }}" aria-label="{{ $l['title'] }}" onfocus="this.select()"><button type="button" class="btn btn-primary" data-dl-copy="{{ $l['url'] }}"><i class="bi bi-clipboard" aria-hidden="true"></i>คัดลอก</button></div>
        <p class="text-muted small mt-2 mb-0">{{ $l['sent'] ? 'ส่งทางอีเมลแล้วด้วย ' : '' }}{{ $l['note'] }} ออกจากหน้านี้แล้วดูลิงก์นี้ซ้ำไม่ได้</p>
    </x-ui.card>
@endif
