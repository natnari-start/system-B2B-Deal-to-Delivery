{{-- เตือนเมื่อดูฉบับเก่า --}}
@if ($v->no !== $live->no)<div class="ux-note t-warning"><i class="bi bi-clock-history" aria-hidden="true"></i><span class="grow"><b>กำลังดูฉบับที่ {{ $v->no }}</b> ตอนนี้ทีมใช้ฉบับที่ {{ $live->no }}</span><a class="btn btn-sm btn-light" href="{{ url()->current() }}">ดูฉบับที่ใช้อยู่</a></div>@endif
