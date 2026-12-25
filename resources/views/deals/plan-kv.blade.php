@php $D = \App\Support\Ui\Ui::class; @endphp
<ul class="ui-kv dl-plan-kv mb-0">
    <li><i class="bi bi-signpost" aria-hidden="true"></i><span>จุดติด</span><b>{{ \App\Models\Deal::BLOCKERS[$p->blocker] ?? 'ไม่มี' }}</b></li>
    <li><i class="bi bi-list-task" aria-hidden="true"></i><span>งานถัดไป</span><b>{{ $p->next_step }}</b></li>
    <li><i class="bi bi-person" aria-hidden="true"></i><span>ผู้รับผิดชอบ</span><b>{{ $p->assignee?->name ?? '-' }}</b></li>
    <li><i class="bi bi-calendar3" aria-hidden="true"></i><span>วันทบทวน</span><b>{{ $D::date($p->review_at, $p->review_at?->format('H:i') === '00:00' ? 'long' : 'time') }}</b></li>
    @if ($p->playbook_no)<li><i class="bi bi-journal-bookmark" aria-hidden="true"></i><span>คู่มือที่ใช้</span><b><a href="{{ $p->blocker ? route('playbook.blockers', ['v' => $p->playbook_no]).'#'.$p->blocker : route('playbook.section', [\App\Models\PlaybookVersion::STAGE[$p->stage], 'v' => $p->playbook_no]) }}">ฉบับที่ {{ $p->playbook_no }}</a></b></li>@endif
</ul>
@if ($p->approach)<h3 class="dl-h">วิธีที่จะใช้</h3><p class="dl-pre mb-0">{{ $p->approach }}</p>@endif
@if ($p->note)<h3 class="dl-h">โน้ต</h3><p class="dl-pre mb-0">{{ $p->note }}</p>@endif
