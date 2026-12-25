@extends('shop.layout')
@section('title', 'ไม่มีรายการนี้แล้ว')
@section('robots')<meta name="robots" content="noindex">@endsection
@section('content')
<div class="sf-wrap"><div class="sf-empty" style="padding-bottom:26px"><h2>ไม่มีรายการนี้แล้ว</h2><p>ดูรายการอื่น หรือบอกเรื่องที่อยากให้ช่วย</p><a class="sf-btn is-go" href="{{ route('shop.index') }}">ดูทั้งหมด</a> <a class="sf-btn" href="{{ route('shop.contact') }}">ติดต่อเรา</a></div>
    @if ($more)<div class="sf-items is-grid" style="margin-bottom:56px">@foreach ($more as $c)@include('shop.parts.card')@endforeach</div>@endif</div>
@endsection
