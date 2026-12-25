<form method="POST" action="{{ route('ai.brief', $r->lead_id) }}" class="dl-ai-r">
    @csrf<input type="hidden" name="run" value="{{ $r->id }}">
    <div class="ux-field"><label for="ab_o{{ $r->id }}">ประโยคเปิดสาย</label><textarea class="form-control" id="ab_o{{ $r->id }}" name="opener" rows="3" maxlength="500">{{ $a['opening'] }}</textarea>@include('ai.refs', ['refs' => $a['opening_refs']])</div>
    <div class="ux-field"><label for="ab_q{{ $r->id }}">คำถามที่ต้องยืนยัน</label><textarea class="form-control" id="ab_q{{ $r->id }}" name="questions" rows="6" maxlength="2000">{{ implode("\n", array_column($a['questions'], 'text')) }}</textarea><div class="hint">บรรทัดละ 1 คำถาม แก้ได้ก่อนบันทึก</div>
        <ul class="dl-ai-q">@foreach ($a['questions'] as $q)<li><b>ข้อ {{ $loop->iteration }}</b> @include('ai.refs', ['refs' => $q['refs']])</li>@endforeach</ul></div>
    @include('ai.foot')
    @if ($r->lead->opener || $r->lead->questions)<p class="text-muted">บันทึกแล้วบทเดิมถูกแทนที่</p>@endif
    <div class="dl-acts"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>ใช้บรีฟนี้</button><button type="button" class="btn btn-light" data-ai-again>ลองใหม่</button><button type="button" class="btn btn-light" data-ai-close>ปิด</button></div>
</form>
