@props(['items' => []])
{{-- มุมมองสำเร็จรูป + มุมมองที่ผู้ใช้บันทึกเอง: :items="[['label' => 'ทั้งหมด', 'q' => ''], ['label' => 'ค้างชำระ', 'q' => 'k=owe']]" --}}
<div class="ux-chips is-scroll" data-ux-views="{{ \App\Support\Ui\Ui::json($items) }}">
    @foreach ($items as $v)<a class="ux-chip" href="{{ url()->current() }}{{ $v['q'] !== '' ? '?'.$v['q'] : '' }}">{{ $v['label'] }}</a>@endforeach
</div>
