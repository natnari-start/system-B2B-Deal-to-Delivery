@php $me = auth()->user(); @endphp
<div class="dropdown-menu {{ ($align ?? '') === 'end' ? 'dropdown-menu-end' : '' }} sb-profile-menu">
    <div class="px-2 py-2 d-flex align-items-center gap-2">
        <span class="sb-avatar sb-avatar-lg">{{ \App\Support\Ui\Ui::initial($me->name) }}</span>
        <div class="lh-sm min-w-0">
            <strong class="d-block text-truncate">{{ $me->name }}</strong>
            <small class="text-muted">{{ $me->roleLabel() }}</small>
        </div>
    </div>
    <div class="dropdown-divider"></div>
    <a class="dropdown-item" href="{{ route('account') }}"><i class="bi bi-person-circle me-2"></i>บัญชีของฉัน</a>
    <a class="dropdown-item" href="{{ route('guide.index') }}"><i class="bi bi-book me-2"></i>วิธีใช้</a>
    @can(\App\Support\Permissions::HUB)
        <a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>ตั้งค่า</a>
    @endcan
    <div class="dropdown-divider"></div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ</button>
    </form>
</div>
