@php $ui = \App\Support\Ui\Ui::class; @endphp
<div class="ui-panel-head">
    <x-ui.av :name="$u->name" class="lg" />
    <div class="min-w-0"><h3>{{ $u->name }}</h3><x-ui.pill tone="info">{{ $role->label }}</x-ui.pill></div>
</div>
<x-ui.facts :items="['อีเมล' => $u->email, 'เบอร์โทร' => $u->phone, 'เข้าใช้ล่าสุด' => $u->last_login_at ? $ui::date($u->last_login_at, 'time') : 'ยังไม่เคยเข้า', 'บัญชี' => $u->is_active ? 'ใช้งาน' : 'ปิดใช้งาน']" />
@if ($can)<div class="d-flex flex-wrap gap-2 mt-3">@foreach ($can as [$label, $desc])<x-ui.pill tone="info" icon="check2">{{ $label }}</x-ui.pill>@endforeach</div>@endif
@if ($me)
    <p class="text-muted small mt-3 mb-0">นี่คือบัญชีของคุณ บทบาทให้เจ้าของระบบเป็นคนเปลี่ยน</p>
@else
    <div class="ui-panel-actions">
        <button type="button" class="btn btn-soft" data-ux-form="#roleForm" data-title="บทบาทของ {{ $u->name }}" data-action="{{ route('settings.team.role', $u->id) }}" data-method="PUT" data-values="{{ $ui::json(['role_id' => $role->id]) }}"><i class="bi bi-person-badge" aria-hidden="true"></i>เปลี่ยนบทบาท</button>
        <button type="button" class="btn btn-light text-danger" data-ux-post="{{ route('settings.team.remove', $u->id) }}" data-ask="เอา {{ $u->name }} ออกจากพื้นที่นี้ ?" data-ask-text="เข้าพื้นที่นี้ไม่ได้ทันที บัญชีและประวัติยังอยู่ เชิญกลับมาได้"><i class="bi bi-person-dash" aria-hidden="true"></i>เอาออก</button>
    </div>
@endif
