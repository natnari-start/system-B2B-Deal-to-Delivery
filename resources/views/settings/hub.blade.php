@extends('layouts.admin')

@section('title', 'ตั้งค่า')

@section('content')
<x-ui.head title="ตั้งค่า" icon="gear" :sub="Gate::allows(\App\Support\Permissions::SETTINGS) ? 'ตั้งค่าของทั้งระบบ' : 'หัวข้อที่บทบาทของคุณเปิดได้'" />

<div class="settings-groups">
    @foreach ($groups as $g)
        <a href="{{ $g['items'][0]['url'] }}" class="settings-group">
            <span class="ico"><i class="bi bi-{{ $g['icon'] }}" aria-hidden="true"></i></span>
            <strong>{{ $g['label'] }}</strong>
            <small>{{ $g['desc'] }}</small>
            <span class="meta"><span>{{ count($g['items']) }} หัวข้อ</span><i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
        </a>
    @endforeach
</div>

<div class="ui-row c-2">
    @foreach ($groups as $g)
        <x-ui.card :title="$g['label']" :icon="$g['icon']">
            <div class="d-grid gap-1">
                @foreach ($g['items'] as $i)
                    <a href="{{ $i['url'] }}" class="dash-link"><span><i class="bi bi-{{ $i['icon'] }} me-2 text-muted" aria-hidden="true"></i>{{ $i['label'] }}</span><i class="bi bi-chevron-right small text-muted" aria-hidden="true"></i></a>
                @endforeach
            </div>
        </x-ui.card>
    @endforeach
</div>
<p class="text-muted small text-center mt-3 mb-0">{{ config('dealone.name') }} เวอร์ชัน {{ config('dealone.version') }}</p>
@endsection
