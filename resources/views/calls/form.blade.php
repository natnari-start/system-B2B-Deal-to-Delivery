@extends('layouts.admin')

@section('title', $c->exists ? 'แก้บันทึกการโทร' : 'บันทึกการโทร')
@section('page-title', $c->exists ? 'แก้บันทึกการโทร' : 'บันทึกการโทร')
@section('no-page-head', '1')

@section('content')
@php
    $new = ! $c->exists; $R = \App\Models\Call::RESULTS; $I = collect(\App\Models\Call::INTEREST)->map(fn ($x) => $x[0])->all();
    $open = $l->contacts->where('is_blocked', false); $pick = old('contact_id', $new ? $open->first()?->id : $c->contact_id);
    $rows = collect(old('products', $has))->filter(fn ($v, $id) => isset($has[$id]) || isset($catalog[$id]));
    $names = $catalog + $l->products->mapWithKeys(fn ($p) => [$p->id => $p->name.' ('.$p->vendor->name.')'])->all() + ($new ? [] : $c->products->mapWithKeys(fn ($p) => [$p->id => $p->name.' ('.$p->vendor->name.')'])->all());
    $talk = $new ? 'result=talked|callback|refused|stop' : null; $q = $l->questionList();
@endphp
<x-ui.head :title="$new ? 'บันทึกการโทร' : 'แก้บันทึกการโทร'" icon="telephone-plus" :sub="$l->company"><a class="btn btn-light" href="{{ route('leads.show', $l) }}">ยกเลิก</a></x-ui.head>
<form method="POST" action="{{ $new ? route('calls.store', $l) : route('calls.update', $c) }}" class="ux-form dl-call" novalidate data-ux-draft="call-{{ $l->id }}-{{ $c->id ?? 'new' }}">
    @csrf @unless ($new) @method('PUT') @endunless
    @if ($new)<input type="hidden" name="request_id" value="{{ old('request_id', $c->request_id) }}" data-no-draft>@endif
    <div class="ui-card min-w-0">
        <section class="ux-sec">
            <h2><span class="no">1</span>ผลการโทร</h2>
            <div class="ux-fields">
                @if ($new)<x-ui.field name="result" label="ผลการโทร" type="opts" :opts="collect($R)->map(fn ($r, $k) => ['value' => $k, 'label' => $r[0], 'icon' => $r[2]])->values()->all()" req="เลือกผลการโทร" />
                @else<div class="ux-field wide"><span class="lbl">ผลการโทร</span><div><x-ui.pill :tone="$R[$c->result][1]" :icon="$R[$c->result][2]">{{ $R[$c->result][0] }}</x-ui.pill></div><div class="hint">เปลี่ยนไม่ได้ ถ้าบันทึกผิดให้ยกเลิกสายนี้แล้วบันทึกใหม่</div></div>@endif
                @if ($open->isNotEmpty())<x-ui.field name="contact_id" label="คุยกับใคร" type="select" :opts="$open->mapWithKeys(fn ($x) => [$x->id => $x->name.($x->title ? ' ('.$x->title.')' : '')])->all()" :value="$pick" ph="ไม่ระบุ" />@endif
                <div class="dl-when"><x-ui.field name="called_on" label="วันที่โทร" type="date" :value="$c->called_at" :max="today()->toDateString()" req /><x-ui.field name="called_time" label="เวลา" :value="$c->called_at->format('H:i')" req max="5" en /></div>
                @if ($new)<div class="ux-note t-danger wide" data-when="result=stop"><i class="bi bi-slash-circle" aria-hidden="true"></i><span class="grow">บันทึกแล้วระบบตั้งห้ามติดต่อให้ทันที{{ $open->isEmpty() ? 'ทั้งบริษัท' : ' ถ้าไม่ระบุว่าคุยกับใคร จะห้ามทั้งบริษัท' }}</span></div>@endif
                <x-ui.field name="note" label="จดสิ่งที่คุย" type="textarea" rows="4" :value="$c->note" max="5000" />
                @if ($new && \App\Services\Ai\OpenRouter::on())<div class="wide dl-ai-in" data-when="result=talked|callback|refused">@include('ai.box', ['job' => 'notes', 'id' => $l->id, 'label' => 'ให้ AI แยกโน้ต', 'from' => 'note'])</div>@endif
            </div>
        </section>
        <section class="ux-sec" @if ($talk) data-when="{{ $talk }}" @elseif ($c->result === 'noanswer') hidden @endif>
            <h2><span class="no">2</span>สิ่งที่ลูกค้ายืนยัน</h2>
            <div class="ux-fields">
                @if ($new)<x-ui.field name="needs" label="ความต้องการที่ลูกค้าพูดเอง" type="textarea" rows="3" max="3000" hint="บรรทัดละ 1 เรื่อง เก็บเป็นหลักฐานแบบลูกค้ายืนยัน เรื่องที่คาดเองไม่ต้องใส่" />
                @elseif ($c->facts->isNotEmpty())<div class="ux-field wide"><span class="lbl">ความต้องการที่ลูกค้าพูดเอง</span><ul class="dl-qs">@foreach ($c->facts as $f)<li><i class="bi bi-patch-check" aria-hidden="true"></i>{{ $f->text }}</li>@endforeach</ul><div class="hint">แก้ที่การ์ดหลักฐานในหน้าลีด</div></div>@endif
                <div class="ux-field wide @error('products') is-bad @enderror" data-pitch><span class="lbl">สินค้าที่คุยและความสนใจ</span>
                    <div class="dl-pitch">@foreach ($rows as $id => $v)<div class="dl-pr"><span>{{ $names[$id] ?? '-' }}</span><select class="form-select" name="products[{{ $id }}]" aria-label="ความสนใจต่อ {{ $names[$id] ?? '' }}"><option value="">ไม่ได้คุย</option>@foreach ($I as $k => $t)<option value="{{ $k }}" @selected($v === $k)>{{ $t }}</option>@endforeach</select></div>@endforeach</div>
                    @if ($catalog)<select class="form-select mt-2" data-pitch-add aria-label="เพิ่มสินค้าอื่น" data-no-draft><option value="">+ คุยสินค้าอื่นด้วย</option>@foreach ($catalog as $id => $t)<option value="{{ $id }}">{{ $t }}</option>@endforeach</select>@endif
                    <div class="hint">คุยแล้วแต่ไม่ได้ถามว่าสนใจไหม เลือก ไม่ได้สอบถาม</div><div class="err">{{ $errors->first('products') }}</div></div>
                <x-ui.field name="promise" label="สิ่งที่เรารับปาก" type="textarea" rows="2" :value="$c->promise" max="2000" ph="เช่น ส่งราคา 8 สาขาภายในวันศุกร์" />
                @if ($new)<x-ui.field name="mail_ok" label="ขออนุญาตส่งอีเมลแล้วหรือยัง" type="opts" :opts="['yes' => 'อนุญาต', 'no' => 'ไม่อนุญาต', '' => 'ไม่ได้ถาม']" value="" />
                @foreach ($open as $x)@if ($x->mustInform())<div class="dl-inform" data-when="contact_id={{ $x->id }}"><details><summary>บทแจ้งเจ้าของข้อมูล อ่านตอนเริ่มสาย</summary><p class="dl-pre">{{ \App\Support\Privacy::script($x, auth()->user()) }}</p></details></div>@endif @endforeach
                @if ($open->contains(fn ($x) => $x->mustInform()))<x-ui.field name="informed" label="แจ้งแล้วว่าได้ข้อมูลมาจากไหน" type="switch" hint="ใช้กับผู้ติดต่อที่เราหาข้อมูลมาเอง" data-when="contact_id={{ $open->filter(fn ($x) => $x->mustInform())->pluck('id')->implode('|') }}" />@endif @endif
            </div>
        </section>
        <section class="ux-sec" @if ($new) data-when="result=talked|callback|noanswer|refused" @endif>
            <h2><span class="no">3</span>ทำอะไรต่อ</h2>
            <div class="ux-fields">
                @if ($due->isNotEmpty())<div class="ux-field wide"><span class="lbl">งานที่สายนี้ทำเสร็จ</span>@foreach ($due as $a)<label class="dl-sure"><input type="checkbox" class="form-check-input" name="done[]" value="{{ $a->id }}" data-no-draft @checked(in_array($a->id, array_map('intval', (array) old('done', $a->type === 'call' && $a->starts_at->lt(today()->addDay()) ? [$a->id] : [])), true))><span>{{ $a->title }} <small class="text-muted">{{ \App\Support\Ui\Ui::date($a->starts_at) }}</small></span></label>@endforeach<div class="hint">ติ๊กไว้ให้เฉพาะงานโทรที่ถึงกำหนดแล้ว เอาออกได้</div></div>@endif
                @include('partials.follow', ['x' => $c])
            </div>
        </section>
    </div>
    <aside class="ux-sum d-grid gap-3 min-w-0">
        <div class="ui-card dl-brief">
            <div class="ui-card-head"><h2><i class="bi bi-chat-quote" aria-hidden="true"></i>บทก่อนโทร</h2></div>
            @if ($l->opener)<p class="dl-pre"><b>{{ $l->opener }}</b></p>@endif
            @if ($q)<ul class="dl-qs">@foreach ($q as $x)<li><i class="bi bi-question-circle" aria-hidden="true"></i>{{ $x }}</li>@endforeach</ul>@endif
            @unless ($l->opener || $q)<p class="text-muted mb-0">ยังไม่ได้เขียนบทไว้</p>@endunless
            <a class="dl-more" href="{{ route('playbook.section', 'talk') }}" target="_blank" rel="noopener"><i class="bi bi-journal-bookmark" aria-hidden="true"></i>คู่มือเริ่มบทสนทนา</a>
        </div>
        <div class="d-grid gap-2 ux-hide-m"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึก</button>@if ($new)<button type="submit" name="then" value="email" class="btn btn-soft">บันทึกแล้วเขียนอีเมลต่อ</button>@endif</div>
    </aside>
    <div class="ux-dock"><div><small>{{ $l->company }}</small></div><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form>
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
