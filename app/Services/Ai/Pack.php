<?php

namespace App\Services\Ai;

use App\Models\Activity;
use App\Models\Call;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Email;
use App\Models\Fact;
use App\Models\Lead;
use App\Support\Ui\Ui;
use Illuminate\Support\Collection;

/** รวบรวมหลักฐานที่จะส่ง เฉพาะที่ทีมบันทึกหรืออนุมัติแล้ว แต่ละชิ้นมีเลขให้ AI อ้างกลับ */
class Pack
{
    public readonly Redactor $red;

    /** @var array<string, array{type: string, id: int, label: string, kind: string, solid: bool, said: bool, date: ?string, text: string}> */
    public array $items = [];

    /** @var Collection<int, Contact> */
    public Collection $contacts;

    public function __construct(public readonly Lead $lead)
    {
        $this->red = new Redactor;
        $this->contacts = $lead->contacts()->get();
        // คนที่ห้ามติดต่อก็ยังเป็นข้อมูลส่วนบุคคล ต้องปิดชื่อด้วย
        foreach ($this->contacts as $c) {
            $this->red->person($c->name, $c);
        }
    }

    public function add(string $type, int $id, string $label, string $kind, string $text, ?\DateTimeInterface $on = null, bool $solid = true, bool $said = false): void
    {
        $text = trim(mb_substr(trim($text), 0, 3000));
        if ($text !== '') {
            $this->items['E'.(count($this->items) + 1)] = ['type' => $type, 'id' => $id, 'label' => mb_substr($label, 0, 160), 'kind' => $kind, 'solid' => $solid, 'said' => $said, 'date' => $on?->format('Y-m-d'), 'text' => $text];
        }
    }

    /** หลักฐานในทะเบียนของลีด */
    public function facts(): self
    {
        $rows = Fact::live()->where('lead_id', $this->lead->id)->with('source')->latest('id')->limit(40)->get();
        $rows->each(fn ($f) => $f->said_by && $this->red->person($f->said_by, $this->contacts->firstWhere('name', $f->said_by)));
        foreach ($rows as $f) {
            $on = $f->happened_on ?? $f->source?->seen_on ?? $f->created_at;
            [$kind, $solid, $said] = match ($f->kind) {
                'customer' => ['ลูกค้ายืนยัน', true, true], 'source' => ['มีที่มา', true, false], default => ['สันนิษฐาน', false, false],
            };
            $this->add('fact', $f->id, ($f->kind === 'customer' ? (Fact::VIA[$f->said_via] ?? 'ลูกค้า') : $kind).' '.Ui::date($on), $kind, $f->text.($f->said_by ? ' (ผู้พูด '.$this->red->clean($f->said_by).')' : ''), $on, $solid, $said);
        }

        return $this;
    }

    public function sources(): self
    {
        foreach ($this->lead->sources()->where('status', 'ok')->latest('id')->limit(5)->get() as $s) {
            $this->add('source', $s->id, $s->title, 'มีที่มา', $s->title.': '.$s->body, $s->seen_on);
        }

        return $this;
    }

    public function note(): self
    {
        $this->add('note', $this->lead->id, 'โน้ตฝ่ายขาย', 'โน้ตของทีม', (string) $this->lead->note);

        return $this;
    }

    /** สาย อีเมลที่ส่ง และนัดที่เสร็จแล้ว */
    public function touches(?Deal $d = null): self
    {
        $calls = Call::valid()->where('lead_id', $this->lead->id)->latest('called_at')->limit(8)->get();
        $calls->each(fn ($c) => $c->contact_name && $this->red->person($c->contact_name, $this->contacts->firstWhere('name', $c->contact_name)));
        foreach ($calls as $c) {
            $this->call($c);
        }
        foreach (Activity::where('lead_id', $this->lead->id)->when($d, fn ($q) => $q->where(fn ($x) => $x->whereNull('deal_id')->orWhere('deal_id', $d->id)))->where('status', 'done')->whereNotNull('outcome')->latest('actual_at')->limit(8)->get() as $a) {
            $talk = Activity::TYPES[$a->type][2];
            $this->add('task', $a->id, ($talk ? 'นัด ' : 'งาน ').Ui::date($a->actual_at), $talk ? 'ผลของนัดกับลูกค้า' : 'งานภายในที่เสร็จแล้ว', $a->title.' ผล: '.$a->outcome, $a->actual_at, true, $talk);
        }
        foreach (Email::valid()->where('lead_id', $this->lead->id)->where('status', 'sent')->latest('sent_at')->limit(4)->get() as $e) {
            $this->red->person($e->to_name, $this->contacts->firstWhere('name', $e->to_name));
            $this->add('email', $e->id, 'อีเมล '.Ui::date($e->sent_at), 'อีเมลที่เราส่ง', $e->subject.': '.mb_substr($e->body, 0, 1200), $e->sent_at);
        }

        return $this;
    }

    public function call(Call $c): self
    {
        $c->loadMissing('products');
        $n = array_filter(['ผลการโทร '.Call::RESULTS[$c->result][0], $c->note, $c->promise ? 'เรารับปาก: '.$c->promise : null, $c->next_step ? 'ขั้นตอนถัดไป: '.$c->next_step.($c->follow_on ? ' วันที่ '.Ui::date($c->follow_on, 'full') : '') : null,
            $c->products->isNotEmpty() ? 'สินค้าที่คุย: '.$c->products->map(fn ($p) => $p->name.' ('.(Call::INTEREST[$p->pivot->interest][0] ?? '-').')')->implode(', ') : null]);
        $this->add('call', $c->id, 'สาย '.Ui::date($c->called_at), 'บันทึกการโทร', implode("\n", $n), $c->called_at, true, $c->reached());

        return $this;
    }

    /** @return array<int, array> รูปแบบที่ส่งจริง ตัดข้อมูลส่วนบุคคลแล้ว */
    public function wire(): array
    {
        $out = [];
        foreach ($this->items as $ref => $i) {
            $out[] = array_filter(['id' => $ref, 'kind' => $i['kind'], 'date' => $i['date'], 'text' => $this->red->clean($i['text'])]);
        }

        return $out;
    }

    public function solid(): bool
    {
        return (bool) array_filter($this->items, fn ($i) => $i['solid']);
    }

    /** เลขที่มีจริงและไม่ซ้ำ @return array<int, string> */
    public function valid(mixed $refs, bool $said = false): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($r) => is_string($r) ? strtoupper(trim($r, " []\t")) : '', (array) $refs), fn ($r) => isset($this->items[$r]) && (! $said || $this->items[$r]['said']))));
    }
}
