<x-ui.card title="นำเข้าจาก Notion" icon="journal-arrow-down">
    @if ($notion)<p class="text-muted">ดึงบทจาก Notion มาเป็นร่าง ตรวจและแก้ได้ก่อนเผยแพร่ รูปภาพไม่ถูกนำเข้า</p><button type="button" class="btn btn-soft" data-ux-form="#notionForm"><i class="bi bi-download" aria-hidden="true"></i>นำเข้าจาก Notion</button>
    @else<p class="text-muted mb-0">ยังไม่ได้เชื่อมกับ Notion {{ auth()->user()->isOwner() ? '' : 'ให้เจ้าของระบบใส่รหัสที่หน้าตั้งค่า' }}</p>@if (auth()->user()->isOwner())<a class="btn btn-soft mt-2" href="{{ route('settings.notion') }}">เชื่อมกับ Notion</a>@endif @endif
</x-ui.card>
@if ($spaces)<x-ui.card title="ใช้ของทีมอื่น" icon="copy"><p class="text-muted">คัดลอกฉบับที่ทีมอื่นใช้อยู่มาเป็นร่างของพื้นที่นี้</p><button type="button" class="btn btn-soft" data-ux-form="#copyForm" @disabled($d)>คัดลอกจากพื้นที่อื่น</button>@if ($d)<div class="hint mt-2">เผยแพร่หรือทิ้งร่างก่อนจึงคัดลอกได้</div>@endif</x-ui.card>@endif
