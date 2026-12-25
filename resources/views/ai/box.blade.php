{{-- ปุ่มเรียก AI ใช้ทุกหน้า: job, id, label, from = ช่องข้อความที่ส่งไปด้วย --}}
@php $on = \App\Services\Ai\OpenRouter::on(); @endphp
@if ($on)<div class="dl-ai" data-ai="{{ $job }}" data-id="{{ $id }}" data-start="{{ route('ai.start') }}" data-preview="{{ route('ai.preview') }}" data-runs="{{ url('ai/runs') }}" @isset($from) data-from="{{ $from }}" @endisset>
    <div class="dl-ai-go"><button type="button" class="btn btn-soft" data-ai-go><i class="bi bi-stars" aria-hidden="true"></i>{{ $label }}</button><button type="button" class="dl-a" data-ai-look>ดูข้อความก่อนส่ง</button></div>
    <div class="dl-ai-w" role="status" hidden><span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span data-ai-say>กำลังอ่านหลักฐาน</span></div>
    <div data-ai-out>{{ $slot ?? '' }}</div>
</div>@endif
