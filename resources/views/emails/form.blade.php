@extends('layouts.admin')

@section('title', 'ร่างอีเมล')
@section('page-title', 'ร่างอีเมล')
@section('no-page-head', '1')

@section('content')
@php
    $ui = \App\Support\Ui\Ui::class; $to = $l->contacts->filter(fn ($c) => $c->email && ! $c->is_blocked); $files = $e->items->whereNotNull('file_path'); $links = old('links', $e->items->whereNotNull('url')->map(fn ($i) => ['label' => $i->label, 'url' => $i->url])->values()->all());
    $ok = $e->contact?->mail_ok; $org = setting('org.name', config('dealone.name'));
@endphp
<x-ui.head title="ร่างอีเมล" icon="envelope" :sub="$l->company"><a class="btn btn-light" href="{{ route('leads.show', $l) }}">กลับไปที่ลีด</a></x-ui.head>
@if ($e->stuck())<div class="ux-note t-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow"><b>ไม่แน่ใจว่าฉบับนี้ส่งออกไปแล้วหรือยัง</b> เซิร์ฟเวอร์หยุดระหว่างส่ง ตรวจในกล่องส่งของอีเมลบริษัทก่อน ถ้ามีแล้วกดบันทึกว่าส่งแล้ว</span></div>@endif
@if ($e->error)<div class="ux-note t-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow"><b>ส่งครั้งก่อนไม่สำเร็จ</b> {{ $e->error }}</span></div>@endif
@if ($e->call)<div class="ux-note"><i class="bi bi-telephone" aria-hidden="true"></i><span class="grow">ร่างจากสายวันที่ {{ $ui::date($e->call->called_at, 'time') }} กับ {{ $e->call->contact_name ?? 'ผู้รับสาย' }} ตรวจตัวเลขและคำยืนยันก่อนส่ง</span><a class="btn btn-sm btn-light" href="{{ route('calls.index', ['q' => $l->company]) }}">เปิดสายต้นทาง</a></div>@endif
<form method="POST" action="{{ route('emails.update', $e) }}" class="ux-form dl-mail" id="mailForm" enctype="multipart/form-data" novalidate>
    @csrf @method('PUT')
    <div class="ui-card min-w-0">
        <section class="ux-sec">
            <h2><span class="no">1</span>ข้อความ</h2>
            <div class="ux-fields">
                <x-ui.field name="contact_id" label="ถึง" type="select" :opts="$to->mapWithKeys(fn ($c) => [$c->id => $c->name.' <'.$c->email.'>'.($c->mail_ok === 'no' ? ' (ไม่อนุญาต)' : '')])->all()" :value="$e->contact_id" ph="เลือกผู้รับ" wide :hint="$to->isEmpty() ? 'ลีดนี้ยังไม่มีผู้ติดต่อที่มีอีเมล เพิ่มที่หน้าลีดก่อน' : ''" />
                @if (! $e->lead->dnc_at && \App\Services\Ai\OpenRouter::on())<div class="wide dl-ai-in">@include('ai.box', ['job' => 'mail', 'id' => $e->id, 'label' => 'ให้ AI ร่างอีเมล'])</div>@endif
                <x-ui.field name="subject" label="หัวเรื่อง" :value="$e->subject" max="200" wide />
                <x-ui.field name="body" label="เนื้อหา" type="textarea" rows="15" :value="$e->body" max="20000" />
            </div>
            <details class="dl-foot"><summary>ท้ายอีเมลที่ระบบใส่ให้</summary><p class="dl-pre">{{ $foot }}</p><p>ไม่ต้องการให้ติดต่ออีก กดที่นี่ (ลิงก์เฉพาะฉบับนี้)</p></details>
        </section>
        <section class="ux-sec">
            <h2><span class="no">2</span>เอกสาร</h2>
            <div class="ux-fields">
                <div class="ux-field wide @if ($errors->has('files') || $errors->has('files.*')) is-bad @endif"><span class="lbl">ไฟล์แนบที่พร้อมส่ง</span>
                    @foreach ($files as $i)<label class="dl-file"><input type="checkbox" class="ux-check" name="keep[]" value="{{ $i->id }}" checked><i class="bi bi-{{ $i->file_mime === 'application/pdf' ? 'file-earmark-pdf' : 'image' }}" aria-hidden="true"></i><span class="min-w-0"><a href="{{ route('emails.file', [$e, $i]) }}">{{ $i->label }}</a><small>{{ number_format($i->size / 1024) }} KB</small></span></label>@endforeach
                    <input type="file" class="form-control" name="files[]" multiple accept=".pdf,image/*" aria-label="เพิ่มไฟล์แนบ"><div class="hint">รูปหรือ PDF รวมกันไม่เกิน 10 MB เอาติ๊กออกเพื่อลบไฟล์เดิม</div><div class="err">{{ $errors->first('files') ?: $errors->first('files.*') }}</div></div>
                <div class="ux-field wide @error('links.*.url') is-bad @enderror" data-links><span class="lbl">ลิงก์ที่พร้อมส่ง</span>
                    @foreach (array_pad(array_values($links), count($links) + 1, []) as $k => $x)<div class="dl-link2"><input class="form-control" name="links[{{ $k }}][label]" value="{{ $x['label'] ?? '' }}" maxlength="200" placeholder="ชื่อเอกสาร" aria-label="ชื่อเอกสาร"><input class="form-control" name="links[{{ $k }}][url]" value="{{ $x['url'] ?? '' }}" maxlength="500" placeholder="https://" aria-label="ลิงก์"></div>@endforeach
                    <button type="button" class="btn btn-sm btn-light" data-link-add>เพิ่มลิงก์</button><div class="err">{{ $errors->first('links.*.url') }}</div></div>
                <x-ui.field name="todo" label="ยังต้องเตรียม" type="textarea" rows="2" max="2000" :value="$e->items->where('kind', 'todo')->pluck('label')->implode(PHP_EOL)" hint="บรรทัดละ 1 เรื่อง ใช้เตือนตัวเอง ไม่ส่งไปกับอีเมล" />
            </div>
        </section>
        <section class="ux-sec"><h2><span class="no">3</span>ทำอะไรต่อ</h2><div class="ux-fields">@include('partials.follow', ['x' => $e])</div></section>
    </div>
    <aside class="ux-sum d-grid gap-3 min-w-0">
        <div class="ui-card">
            <div class="ui-card-head"><h2><i class="bi bi-send" aria-hidden="true"></i>ส่ง</h2></div>
            @if ($ok === 'yes')<div class="ux-note"><i class="bi bi-check-circle" aria-hidden="true"></i><span class="grow">ลูกค้าอนุญาตให้ส่งอีเมลแล้ว {{ $ui::date($e->contact->mail_ok_on) }}</span></div>
            @elseif ($ok === 'no')<div class="ux-note t-danger"><i class="bi bi-slash-circle" aria-hidden="true"></i><span class="grow">ลูกค้าไม่อนุญาตให้ส่งอีเมล</span></div>
            @else<div class="ux-note t-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow"><b>ยังไม่มีบันทึกว่าลูกค้าอนุญาต</b> อีเมลขายที่ผู้รับไม่ยินยอมอาจผิดกฎหมาย</span></div>
            <label class="dl-sure @error('sure') is-bad @enderror"><input type="checkbox" class="ux-check" name="sure" value="1"><span>ลูกค้าขอข้อมูลนี้เอง หรือยอมรับให้ส่งแล้ว</span></label>@error('sure')<p class="text-danger small">{{ $message }}</p>@enderror @endif
            @if ($e->contact && $missing)<p class="text-danger mt-3 mb-0">ยังขาด: {{ implode(', ', $missing) }}</p>@endif
            <div class="d-grid gap-2 mt-3">
                @if ($on)<button type="submit" name="do" value="send" class="btn btn-primary btn-lg"><i class="bi bi-send" aria-hidden="true"></i>ส่งอีเมล</button><p class="text-muted small mb-0">ส่งจาก {{ auth()->user()->name }} ({{ $org }}) ลูกค้าตอบกลับถึง {{ auth()->user()->email }}</p>
                @else<div class="ux-note mb-0"><i class="bi bi-envelope-slash" aria-hidden="true"></i><span class="grow">เจ้าของระบบยังไม่ได้ตั้งอีเมล คัดลอกไปส่งเองก่อนได้</span></div>@endif
                <button type="submit" name="do" value="save" class="btn btn-soft">บันทึกร่าง</button>
            </div>
        </div>
        <div class="ui-card">
            <div class="ui-card-head"><h2><i class="bi bi-clipboard" aria-hidden="true"></i>ส่งเองจากโปรแกรมอื่น</h2></div>
            <p class="text-muted small">บันทึกร่างก่อน แล้วคัดลอกไปส่ง ข้อความที่คัดลอกมีลิงก์ไม่รับการติดต่อให้แล้ว</p>
            <button type="button" class="btn btn-light w-100 mb-3" data-dl-copy="{{ $plain }}"><i class="bi bi-clipboard" aria-hidden="true"></i>คัดลอกทั้งฉบับ</button>
            <div class="dl-when"><x-ui.field name="sent_on" label="วันที่ส่งจริง" type="date" :value="today()->toDateString()" :max="today()->toDateString()" /><x-ui.field name="sent_time" label="เวลา" :value="now()->format('H:i')" max="5" en /></div>
            <button type="submit" name="do" value="self" class="btn btn-light w-100 mt-2">บันทึกว่าส่งแล้ว</button>
        </div>
        <button type="button" class="btn btn-ghost text-danger" data-ux-post="{{ route('emails.destroy', $e) }}" data-method="DELETE" data-ask="ทิ้งร่างนี้ใช่ไหม">ทิ้งร่าง</button>
    </aside>
</form>
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
