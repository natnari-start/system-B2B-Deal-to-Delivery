@extends('layouts.admin')

@section('title', 'แจ้งเตือน')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $T = \App\Support\Notify\Topics::ALL; $C = \App\Models\NotifyTarget::CHANNELS; $line = setting('notify.line_token') !== null; $tg = setting('notify.tg_token') !== null; @endphp
<x-ui.head title="แจ้งเตือน" icon="bell" sub="กระดิ่งในระบบใช้ได้ทันที LINE และ Telegram ต้องเชื่อมก่อน" />

<div class="ui-row c-2 dl-top">
    <x-ui.card title="LINE Official Account" icon="line">
        <x-slot:more>@if ($line)<x-ui.pill tone="success" icon="check2">เชื่อมแล้ว</x-ui.pill>@else<x-ui.pill tone="muted">ยังไม่เชื่อม</x-ui.pill>@endif</x-slot:more>
        @if ($line)<p class="mb-2"><b>{{ setting('notify.line_name') }}</b> {{ setting('notify.line_id') }}@if ($quota)<br><span class="text-muted">เดือนนี้ส่งแล้ว {{ number_format($quota['used']) }}{{ $quota['max'] ? ' จาก '.number_format($quota['max']) : '' }} ข้อความ</span>@endif</p>@endif
        <form method="POST" action="{{ route('settings.notify.channel', 'line') }}" class="ux-form is-plain" novalidate>@csrf @method('PUT')
            <div class="ux-fields">
                <x-ui.field name="token" id="ln_t" label="Channel access token" :req="! $line" :hint="$line ? 'ใส่ใหม่เมื่อต้องการเปลี่ยน' : 'แท็บ Messaging API กด Issue ช่อง long-lived'" max="400" en wide />
                <x-ui.field name="secret" id="ln_s" label="Channel secret" :req="setting('notify.line_secret') === null" hint="แท็บ Basic settings มี 32 ตัว" max="32" en wide />
            </div>
            <div class="dl-acts mt-3"><button type="submit" class="btn btn-primary">{{ $line ? 'บันทึก' : 'เชื่อม LINE' }}</button>
                @if ($line)<button type="button" class="btn btn-light" data-ux-post="{{ route('settings.notify.test', 'line') }}">ส่งทดสอบถึงฉัน</button><button type="button" class="btn btn-light" data-ux-post="{{ route('settings.notify.off', 'line') }}" data-ask="เลิกใช้ LINE" data-ask-text="ระบบลืมกุญแจของ LINE ใส่ใหม่ได้ทุกเมื่อ">เลิกใช้</button>@endif</div>
        </form>
        <div class="ux-note mt-3 mb-0"><i class="bi bi-link-45deg" aria-hidden="true"></i><span class="grow min-w-0">Webhook URL <b class="dl-url">{{ $hook }}</b>@unless ($https)<br><span class="text-danger">LINE ต้องใช้โดเมนที่เป็น https</span>@endunless</span><button type="button" class="btn btn-sm btn-light" data-dl-copy="{{ $hook }}">คัดลอก</button></div>
        <details class="dl-how"><summary>วิธีเชื่อม LINE</summary><ol><li>เปิด LINE Official Account Manager เลือกบัญชีขององค์กร ไปที่ ตั้งค่า > Messaging API แล้วกดใช้ Messaging API</li><li>เปิด LINE Developers เลือก channel นั้น คัดลอก Channel secret และ Channel access token มาใส่ด้านบน</li><li>ที่แท็บ Messaging API เปิด Use webhook</li><li>แต่ละคนเพิ่มเพื่อนกับ OA แล้วผูกบัญชีที่หน้า บัญชีของฉัน</li></ol><p>ข้อความตอนเช้ารวมเป็นข้อความเดียวต่อคน เพื่อประหยัดโควตาของ LINE OA</p></details>
    </x-ui.card>
    <x-ui.card title="Telegram" icon="telegram">
        <x-slot:more>@if ($tg)<x-ui.pill tone="success" icon="check2">เชื่อมแล้ว</x-ui.pill>@else<x-ui.pill tone="muted">ยังไม่เชื่อม</x-ui.pill>@endif</x-slot:more>
        @if ($tg)<p class="mb-2"><b>{{ setting('notify.tg_name') }}</b> {{ '@'.setting('notify.tg_id') }}</p>@endif
        <form method="POST" action="{{ route('settings.notify.channel', 'telegram') }}" class="ux-form is-plain" novalidate>@csrf @method('PUT')
            <div class="ux-fields"><x-ui.field name="token" id="tg_t" label="token ของบอต" :req="! $tg" :hint="$tg ? 'ใส่ใหม่เมื่อต้องการเปลี่ยน' : 'ได้จาก @BotFather'" max="400" en wide /></div>
            <div class="dl-acts mt-3"><button type="submit" class="btn btn-primary">{{ $tg ? 'บันทึก' : 'เชื่อม Telegram' }}</button>
                @if ($tg)<button type="button" class="btn btn-light" data-ux-post="{{ route('settings.notify.test', 'telegram') }}">ส่งทดสอบถึงฉัน</button><button type="button" class="btn btn-light" data-ux-post="{{ route('settings.notify.off', 'telegram') }}" data-ask="เลิกใช้ Telegram" data-ask-text="ระบบลืมกุญแจของบอต ใส่ใหม่ได้ทุกเมื่อ">เลิกใช้</button>@endif</div>
        </form>
        <details class="dl-how"><summary>วิธีเชื่อม Telegram</summary><ol><li>ในแอป Telegram ค้นหา @BotFather แล้วส่ง /newbot</li><li>ตั้งชื่อบอต แล้วคัดลอก token มาใส่ด้านบน</li><li>แต่ละคนผูกบัญชีที่หน้า บัญชีของฉัน</li></ol><p>ใช้บอตนี้กับระบบเดียว ถ้าระบบอื่นใช้บอตเดียวกันอยู่จะผูกบัญชีไม่ได้</p></details>
    </x-ui.card>
</div>

<form method="POST" action="{{ route('settings.notify.update') }}" class="ux-form is-plain" novalidate>@csrf @method('PUT')
    <x-ui.card title="เรื่องที่แจ้ง" icon="list-check" class="mb-3">
        <div class="ux-fields mb-3"><x-ui.field name="hour" label="เวลาส่งสรุปตอนเช้า" type="select" :opts="collect(range(5, 20))->mapWithKeys(fn ($h) => [$h => sprintf('%02d:00 น.', $h)])->all()" :value="setting('notify.hour', '8')" :hint="$cron ? 'เรื่องที่ไม่ได้แจ้งทันทีจะรวมส่งเวลานี้' : 'โฮสต์นี้ยังไม่ได้ตั้ง cron จะส่งเมื่อมีคนเปิดเว็บครั้งแรกหลังเวลานี้'" /></div>
        <div class="dl-rules">
            <div class="h" aria-hidden="true"><span>เรื่อง</span><span>กระดิ่ง</span><span>LINE</span><span>Telegram</span></div>
            @foreach ($T as $k => $t)
                <div class="r"><div class="min-w-0"><b>{{ $t['label'] }}</b><small>{{ $t['kind'] === 'now' ? 'แจ้งทันที' : 'รวมตอนเช้า' }} · {{ $t['who'] }}</small>
                    @isset($t['days'])<label class="days"><span>{{ $t['days'][1] }}</span><input class="form-control" name="rule[{{ $k }}][days]" value="{{ old("rule.$k.days", implode(',', $rules[$k]['days'])) }}" inputmode="text" maxlength="40" aria-label="{{ $t['label'] }} {{ $t['days'][1] }}"><span>วัน</span></label>@error("rule.$k.days")<em class="text-danger">{{ $message }}</em>@enderror @endisset</div>
                    @foreach (['bell' => 'กระดิ่ง', 'line' => 'LINE', 'telegram' => 'Telegram'] as $c => $n)<label class="ck"><input type="checkbox" class="form-check-input" name="rule[{{ $k }}][{{ $c }}]" value="1" @checked($rules[$k][$c]) aria-label="{{ $t['label'] }} ทาง {{ $n }}"><span>{{ $n }}</span></label>@endforeach
                </div>
            @endforeach
        </div>
        <div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกเรื่องที่แจ้ง</button></div>
    </x-ui.card>
</form>

<div class="ui-row c-2 dl-top" id="targets">
    <x-ui.card title="ปลายทางที่ผูกแล้ว" icon="people">
        <x-slot:more>@if ($line || $tg)<button type="button" class="btn btn-sm btn-soft" data-dl-group><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มกลุ่ม</button>@endif</x-slot:more>
        @forelse ($targets as $t)
            <div class="dl-ch"><span class="ti is-{{ $t->channel }}"><i class="bi bi-{{ $C[$t->channel][1] }}" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ $t->user?->name ?? ($t->name ?: 'กลุ่ม') }}</b><small class="{{ $t->last_error ? 'text-danger' : '' }}">{{ $t->last_error ?: ($t->user_id ? $t->name : 'กลุ่ม '.($t->workspace?->name ?? 'ทุกพื้นที่ทำงาน')) }}</small></span><button type="button" class="ux-iconbtn" data-ux-post="{{ route('settings.notify.drop', $t) }}" data-ask="ลบปลายทางนี้" aria-label="ลบ {{ $t->user?->name ?? $t->name }}"><i class="bi bi-trash3" aria-hidden="true"></i></button></div>
        @empty
            <x-ui.empty icon="people" title="ยังไม่มีใครผูก" text="แต่ละคนผูกเองที่หน้า บัญชีของฉัน" />
        @endforelse
        <p class="small text-muted mt-3 mb-0">ข้อความมีชื่อและอีเมลของคนในทีม เลือกกลุ่มที่มีเฉพาะคนในองค์กร</p>
    </x-ui.card>
    <x-ui.card title="ข้อความล่าสุด" icon="send">
        @forelse ($log as $m)
            <div class="dl-ch"><span class="ti is-{{ $m->target->channel }}"><i class="bi bi-{{ $C[$m->target->channel][1] }}" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b class="text-truncate d-block">{{ $m->topic === 'morning' ? 'สรุปตอนเช้า' : ($T[$m->topic]['label'] ?? '') }}</b><small>{{ $m->target->user?->name ?? $m->target->name }} · {{ $ui::date($m->sent_at ?? $m->created_at, 'time') }}{{ $m->error ? ' · '.$m->error : '' }}</small></span><x-ui.pill :tone="['sent' => 'success', 'wait' => 'warning', 'failed' => 'danger'][$m->status]">{{ ['sent' => 'ส่งแล้ว', 'wait' => 'รอส่ง', 'failed' => 'ส่งไม่ได้'][$m->status] }}</x-ui.pill></div>
        @empty
            <x-ui.empty icon="send" title="ยังไม่มีข้อความออก" text="ข้อความที่ส่งเข้า LINE และ Telegram จะขึ้นที่นี่" />
        @endforelse
    </x-ui.card>
</div>
<template id="dlGroupOpts"><option value="">ทุกพื้นที่ทำงาน</option>@foreach ($spaces as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</template>
<span hidden id="dlGroupUrl" data-url="{{ route('settings.notify.group') }}" data-tg="{{ $tg ? 1 : 0 }}"></span>
@endsection
