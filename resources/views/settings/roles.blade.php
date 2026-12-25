@extends('layouts.admin')

@section('title', 'บทบาทและสิทธิ์')

@section('content')
<x-ui.head title="บทบาทและสิทธิ์" icon="shield-lock" sub="เจ้าของระบบได้ทุกสิทธิ์เสมอ บทบาทอื่นใช้สิทธิ์ได้เฉพาะในพื้นที่ทำงานของตัวเอง" />

<form method="POST" action="{{ route('settings.roles.update') }}" class="ux-form is-plain" novalidate>
    @csrf @method('PUT')
    <div class="ui-row c-2">
        @foreach ($roles as $role)
            <x-ui.card :title="$role->label" icon="person-badge">
                <x-slot:more><span class="text-muted small">{{ ($count[$role->id] ?? 0) }} คน</span></x-slot:more>
                <div class="d-grid gap-1">
                    @foreach ($perms as $key => [$label, $desc])
                        <x-ui.field name="perm[{{ $role->key }}][{{ $key }}]" type="switch" :label="$label" :hint="$desc" :value="$role->allows($key)" />
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach
    </div>
    <div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกสิทธิ์</button></div>
</form>
@endsection
