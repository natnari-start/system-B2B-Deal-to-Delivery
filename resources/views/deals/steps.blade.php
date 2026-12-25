{{-- แถบขั้นของดีล กดขั้นเพื่อย้ายได้เมื่อแก้ไขได้ --}}
<nav class="ui-steps dl-steps" aria-label="ขั้นของดีล">@foreach (\App\Models\Deal::STAGES as $i => $s)
    @php $cls = $i < $d->stage || $d->stage === 7 ? 'is-done' : ($i === $d->stage ? 'is-now' : ''); $go = ($can ?? false) && $d->status === 'open' && $i !== $d->stage; @endphp
    @if ($i > 1)<span class="ui-step-line {{ $i <= $d->stage ? 'is-done' : '' }}" aria-hidden="true"></span>@endif
    <{{ $go ? 'a' : 'span' }} class="ui-step {{ $cls }}" @if ($go) href="{{ route('deals.stage', [$d, 'to' => $i]) }}" title="ย้ายไปขั้น{{ $s[0] }}" @endif @if ($i === $d->stage) aria-current="step" @endif><i>@if ($cls === 'is-done')<span class="bi bi-check-lg" aria-hidden="true"></span>@else{{ $i }}@endif</i>{{ $s[0] }}</{{ $go ? 'a' : 'span' }}>
@endforeach</nav>
