@php $ui = \App\Support\Ui\Ui::class; $see = Gate::allows(\App\Support\Permissions::LEADS); @endphp
<div class="ui-panel-head"><span class="ti tint-primary dl-pti"><i class="bi bi-box-seam" aria-hidden="true"></i></span><div class="min-w-0"><h3>{{ $p->name }}</h3><p class="text-muted small mb-1">{{ $p->vendor->name }}{{ $p->category ? ' · '.$p->category->name : '' }}</p>@if ($p->is_active && $p->vendor->is_active)<x-ui.pill tone="success" icon="check-circle">เปิดขาย</x-ui.pill>@else<x-ui.pill tone="muted" icon="pause-circle">{{ $p->is_active ? 'บริษัทปิดอยู่' : 'ปิดอยู่' }}</x-ui.pill>@endif @if ($p->on_web)<x-ui.pill tone="info" icon="globe2">อยู่บนเว็บ</x-ui.pill>@endif</div></div>
<x-ui.facts :items="['ราคา' => $p->price_text, 'ผู้ให้บริการ' => $p->provider ?: $p->vendor->name]" />
@if ($p->detail)<h4>ทำอะไรได้</h4><p class="dl-pre">{{ $p->detail }}</p>@endif
@if ($p->fit)<h4>เหมาะกับใคร</h4><p class="dl-pre">{{ $p->fit }}</p>@endif
@if ($p->note)<h4>โน้ตภายใน</h4><p class="dl-pre">{{ $p->note }}</p>@endif
@if ($see && $n)<h4>ลีดที่จะคุยเรื่องนี้ {{ $n }} ราย</h4><ul class="dl-qs">@foreach ($leads as $l)<li><i class="bi bi-building" aria-hidden="true"></i><a href="{{ route('leads.show', $l) }}">{{ $l->company }}</a></li>@endforeach</ul>@endif
@can(\App\Support\Permissions::CATALOG)
<div class="ui-panel-actions">
    <button type="button" class="btn btn-soft" data-ux-form="#productForm" data-title="แก้ไขสินค้า" data-action="{{ route('catalog.update', $p) }}" data-method="PUT" data-values="{{ $ui::json($p->only(['name', 'vendor_id', 'provider', 'price_text', 'detail', 'fit', 'note', 'is_active']) + ['category' => $p->category?->name]) }}"><i class="bi bi-pencil" aria-hidden="true"></i>แก้ไข</button>
    <a class="btn btn-light" href="{{ route('catalog.web', $p) }}"><i class="bi bi-globe2" aria-hidden="true"></i>หน้าเว็บ</a>
    <button type="button" class="btn btn-light" data-ux-post="{{ route('catalog.destroy', $p) }}" data-method="DELETE"><i class="bi bi-trash3" aria-hidden="true"></i>ลบ</button>
</div>
@endcan
