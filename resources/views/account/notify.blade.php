@php
    use App\Models\NotifyTarget; use App\Support\Notify\{Line, Telegram, Topics, Notifier};
    $on = array_keys(array_filter(['line' => Line::on(), 'telegram' => Telegram::on()])); $mine = NotifyTarget::where('user_id', $u->id)->get()->keyBy('channel');
    $topics = array_filter(Topics::ALL, fn ($t) => ($t['to'] && Gate::any($t['to'])));
@endphp
<div class="ui-row c-2 dl-top" id="notify">
    <x-ui.card title="รับแจ้งเตือนในมือถือ" icon="phone">
        @forelse ($on as $ch)@php [$name, $ic] = NotifyTarget::CHANNELS[$ch]; $t = $mine->get($ch); @endphp
            <div class="dl-ch"><span class="ti is-{{ $ch }}"><i class="bi bi-{{ $ic }}" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ $name }}</b><small class="{{ $t && ! $t->is_active ? 'text-danger' : '' }}">{{ $t ? ($t->is_active ? 'ผูกแล้ว '.$t->name : $t->last_error.' ผูกใหม่อีกครั้ง') : 'ยังไม่ได้ผูก' }}</small></span>
                @if ($t?->is_active)<button type="button" class="btn btn-sm btn-light" data-ux-post="{{ route('account.link.drop', $ch) }}" data-ask="เลิกรับแจ้งเตือนทาง {{ $name }}">เลิกผูก</button>
                @else<button type="button" class="btn btn-sm btn-primary" data-dl-link="{{ route('account.link', $ch) }}" data-check="{{ route('account.link.check', $ch) }}" data-name="{{ $name }}">ผูกบัญชี</button>@endif</div>
        @empty
            <x-ui.empty icon="phone" title="ระบบยังไม่ได้เชื่อม LINE หรือ Telegram" :text="Gate::allows(\App\Support\Permissions::SETTINGS) ? 'เชื่อมที่ ตั้งค่า > แจ้งเตือน แล้วทุกคนผูกบัญชีของตัวเองได้' : 'แจ้งเจ้าของระบบให้เชื่อมที่หน้าตั้งค่า ตอนนี้ดูแจ้งเตือนที่กระดิ่งได้'" />
        @endforelse
    </x-ui.card>
    <x-ui.card title="เรื่องที่อยากรับ" icon="bell">
        <form method="POST" action="{{ route('account.notify') }}" class="ux-form is-plain" novalidate>@csrf @method('PUT')
            <div class="d-grid gap-1">@foreach ($topics as $k => $t)<x-ui.field :name="'topic['.$k.']'" type="switch" :label="$t['label']" :value="in_array($k, $u->notify_off ?? [], true) ? 0 : 1" />@endforeach</div>
            <div class="text-end mt-3"><button type="submit" class="btn btn-soft">บันทึกเรื่องที่รับ</button></div>
        </form>
    </x-ui.card>
</div>
