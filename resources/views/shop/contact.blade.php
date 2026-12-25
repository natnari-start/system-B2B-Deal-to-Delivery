@extends('shop.layout')
@section('title', 'ติดต่อเรา')
@php $me = \App\Support\Storefront::contact(); @endphp
@section('content')
<div class="sf-wrap"><div class="sf-split">
    <div><h1 class="sf-h1">ติดต่อเรา</h1><p class="sf-intro">บอกปัญหาที่อยากแก้ ทีมงานช่วยเลือกสิ่งที่เหมาะให้</p>
        <section class="sf-box" style="margin-top:22px"><h2>{{ $me['name'] }}</h2>@if ($me['address'])<p>{{ $me['address'] }}</p>@endif @if ($me['hours'])<p class="sf-note"><i class="bi bi-clock" aria-hidden="true"></i> {{ $me['hours'] }}</p>@endif
            <p style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px">@if ($me['tel'])<a class="sf-btn is-go" href="tel:{{ $me['tel'] }}"><i class="bi bi-telephone-fill" aria-hidden="true"></i>{{ $me['phone'] }}</a>@endif @if ($me['line'])<a class="sf-btn is-soft" href="{{ $me['line'] }}" target="_blank" rel="noopener"><i class="bi bi-line" aria-hidden="true"></i>LINE</a>@endif @if ($me['email'])<a class="sf-btn is-line" href="mailto:{{ $me['email'] }}"><i class="bi bi-envelope" aria-hidden="true"></i>{{ $me['email'] }}</a>@endif</p></section></div>
    @if (session('sent'))<div class="sf-box sf-done" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i><h2>{{ session('sent') }}</h2><p>ถ้ารีบโทรหาเราได้เลย</p></div>@else @include('shop.parts.form', ['title' => 'ฝากข้อความ', 'class' => 'sf-box sf-form', 'c' => null])@endif
</div></div>
@endsection
