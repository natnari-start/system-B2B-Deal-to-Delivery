@php $ui = \App\Support\Ui\Ui::class; $me = auth()->user()->is($u); @endphp
<div class="ui-panel-head">
    <x-ui.av :name="$u->name" class="lg" />
    <div class="min-w-0"><h3>{{ $u->name }}</h3><x-ui.pill map="active" :status="$u->is_active" /></div>
</div>
<x-ui.facts :items="['อีเมล' => $u->email, 'เบอร์โทร' => $u->phone, 'เข้าใช้ล่าสุด' => $u->last_login_at ? $ui::date($u->last_login_at, 'time') : 'ยังไม่เคยเข้า', 'สร้างเมื่อ' => $ui::date($u->created_at)]" />
<div class="d-flex flex-wrap gap-2 mt-3">
    @if ($u->isOwner())<x-ui.pill tone="gold" icon="star">เจ้าของระบบ เห็นทุกพื้นที่</x-ui.pill>
    @else @forelse ($u->workspaces as $w)<x-ui.pill tone="info" icon="layers">{{ $w->name }}: {{ $u->roleLabel($w->id) }}</x-ui.pill>@empty<span class="text-muted">ยังไม่อยู่ในพื้นที่ทำงานใด เชิญได้ที่หน้าทีม</span>@endforelse @endif
</div>
<div class="ui-panel-actions">
    <button type="button" class="btn btn-soft" data-ux-form="#userEdit" data-title="แก้ไข {{ $u->name }}" data-action="{{ route('settings.users.update', $u) }}" data-method="PUT" data-values="{{ $ui::json($u->only(['name', 'email', 'phone']) + ['is_owner' => (int) $u->is_owner]) }}"><i class="bi bi-pencil" aria-hidden="true"></i>แก้ไข</button>
    @unless ($me)
        <button type="button" class="btn btn-light" data-ux-post="{{ route('settings.users.link', $u) }}"><i class="bi bi-key" aria-hidden="true"></i>ลิงก์ตั้งรหัสผ่าน</button>
        <button type="button" class="btn btn-light {{ $u->is_active ? 'text-danger' : '' }}" data-ux-post="{{ route('settings.users.active', [$u, 'on' => $u->is_active ? 0 : 1]) }}"><i class="bi bi-{{ $u->is_active ? 'pause-circle' : 'play-circle' }}" aria-hidden="true"></i>{{ $u->is_active ? 'ปิดบัญชี' : 'เปิดบัญชี' }}</button>
    @endunless
</div>
