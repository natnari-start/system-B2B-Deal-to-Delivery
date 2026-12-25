<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Contact;
use App\Models\DncEvent;
use App\Models\Lead;
use App\Support\LeadKeys;
use App\Support\Notify\Notifier;
use App\Support\Ui\Ui;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * ด่านกลางของการห้ามติดต่อ ทุกช่องทางที่ติดต่อลูกค้าต้องผ่าน guard() ก่อน
 * ความจริงอยู่ที่ dnc_keys ที่เดียว ส่วน contacts.is_blocked และ leads.dnc_at คำนวณตามมา
 */
class DoNotContact
{
    public const KINDS = ['phone' => 'เบอร์โทร', 'email' => 'อีเมล', 'domain' => 'เว็บไซต์', 'name' => 'ชื่อบริษัท'];

    public function __construct(private WorkspaceContext $ctx, private Audit $audit, private LeadService $leads) {}

    /* ---------------- ตรวจ ---------------- */

    /** หยุดคำสั่งที่จะติดต่อลูกค้า ใช้กับโทร อีเมล และนัดทุกชนิด */
    public function guard(Lead $l, ?Contact $c = null): void
    {
        if ($l->dnc_at || $c?->is_blocked) {
            $this->stop(($c?->is_blocked && ! $l->dnc_at ? $c->name : $l->company).' อยู่ในรายชื่อห้ามติดต่อ', $l);
        }
    }

    public function stop(string $why, Lead $l): never
    {
        throw new HttpResponseException(request()->expectsJson() ? Ui::fail($why) : redirect()->route('leads.show', $l)->with('error', $why));
    }

    /**
     * ข้อมูลที่จะบันทึกตรงกับรายชื่อห้ามติดต่อข้อไหน ชื่อบริษัทตรงอย่างเดียวไม่นับที่นี่
     *
     * @return array<int, string> ชนิดที่ตรง
     */
    public function hits(array $phones = [], array $emails = [], ?string $website = null, ?int $ws = null): array
    {
        $want = $this->hashes($phones, $emails, $website, null, true);
        if (! $want) {
            return [];
        }
        $have = DB::table('dnc_keys')->where('workspace_id', $ws ?? $this->ctx->id())->whereIn('hash', array_keys($want))->pluck('hash')->all();

        return array_values(array_unique(array_map(fn ($h) => $want[$h], $have)));
    }

    public function nameHit(string $company): bool
    {
        return DB::table('dnc_keys')->where('workspace_id', $this->ctx->id())->where('hash', $this->hash('name', LeadKeys::company($company)))->exists();
    }

    /** ทุกค่าที่ห้ามในพื้นที่นี้ สำหรับตรวจหลายร้อยแถวครั้งเดียว @return array<string, int> */
    public function all(): array
    {
        return DB::table('dnc_keys')->where('workspace_id', $this->ctx->id())->pluck('hash')->flip()->all();
    }

    /** @return array<string, string> ค่า hash => ชนิด */
    public function hashes(array $phones, array $emails, ?string $website = null, ?string $company = null, bool $mailDomains = false): array
    {
        $out = [];
        foreach ($phones as $p) {
            if ($k = LeadKeys::phone($p)) {
                $out[$this->hash('phone', $k)] = 'phone';
            }
        }
        foreach (array_filter($emails) as $e) {
            $out[$this->hash('email', mb_strtolower(trim($e)))] = 'email';
            if ($mailDomains && $d = LeadKeys::mailDomain($e)) {
                $out[$this->hash('domain', $d)] = 'domain';
            }
        }
        if ($d = LeadKeys::domain($website)) {
            $out[$this->hash('domain', $d)] = 'domain';
        }
        if ($company !== null) {
            $out[$this->hash('name', LeadKeys::company($company))] = 'name';
        }

        return $out;
    }

    private function hash(string $kind, string $v): string
    {
        return hash_hmac('sha256', $kind.':'.$v, (string) config('app.key'));
    }

    /* ---------------- ตั้งและยกเลิก ---------------- */

    public function lead(Lead $l, string $reason, ?string $note): DncEvent
    {
        $l->loadMissing('contacts');

        return $this->set($l, null, $l->company, $reason, $note, $this->hashes([$l->phone, ...$l->contacts->pluck('phone')], $l->contacts->pluck('email')->all(), $l->website, $l->company));
    }

    public function contact(Lead $l, Contact $c, string $reason, ?string $note, ?string $by = null): DncEvent
    {
        return $this->set($l, $c, $c->name.' ('.$l->company.')', $reason, $note, $this->hashes([$c->phone], [$c->email]), null, $by);
    }

    /** มีคนแจ้งมาโดยไม่มีลีดในระบบ */
    public function manual(string $label, ?string $phone, ?string $email, string $reason, ?string $note, ?int $ws = null, ?string $by = null): DncEvent
    {
        return $this->set(null, null, $label, $reason, $note, $this->hashes([$phone], [$email]), $ws, $by);
    }

    private function set(?Lead $l, ?Contact $c, string $label, string $reason, ?string $note, array $hashes, ?int $ws = null, ?string $by = null): DncEvent
    {
        return DB::transaction(function () use ($l, $c, $label, $reason, $note, $hashes, $ws, $by) {
            $ws = $l?->workspace_id ?? $ws ?? $this->ctx->id();
            $u = auth()->user();
            $e = DncEvent::create(['workspace_id' => $ws, 'lead_id' => $l?->id, 'contact_id' => $c?->id, 'scope' => $c ? 'contact' : ($l ? 'lead' : 'manual'), 'label' => mb_substr($label, 0, 200), 'reason' => $reason, 'note' => $note, 'created_by' => $u?->id, 'created_name' => $by ?? $u?->name]);
            DB::table('dnc_keys')->insertOrIgnore(array_map(fn ($h, $k) => ['workspace_id' => $ws, 'dnc_event_id' => $e->id, 'kind' => $k, 'hash' => $h], array_keys($hashes), $hashes));
            if ($l && ! $c) {
                $l->update(['dnc_at' => now(), 'contract_ok' => false]);
            }
            // นัดที่ต้องคุยกับลูกค้ายกเลิกทันที งานภายในยังอยู่
            if ($l) {
                app(CalendarService::class)->cancelWhere(fn ($q) => $q->where('lead_id', $l->id)->whereIn('type', Activity::contactTypes())->when($c, fn ($x) => $x->where('contact_id', $c->id)), 'ตั้งห้ามติดต่อ');
            }
            $this->recompute($ws);
            $this->audit->log('dnc.set', 'ตั้งห้ามติดต่อ '.$label, [], $ws, $l ? 'lead:'.$l->id : null);
            Notifier::now('dnc', (string) $e->id, $ws, 'ตั้งห้ามติดต่อ '.$label, DncEvent::REASONS[$reason], route('dnc.index', [], false), $l?->owner_id);

            return $e;
        });
    }

    /** ลูกค้าไม่รับการขาย แต่มีงานตามสัญญาค้างอยู่ ผู้จัดการเปิดให้นัดเรื่องส่งมอบและชำระเงินได้ เบอร์ยังปิดเหมือนเดิม */
    public function contract(Lead $l, bool $on, ?string $note): void
    {
        $l->update(['contract_ok' => $on]);
        $this->audit->log('dnc.contract', ($on ? 'เปิด' : 'ปิด').'ให้คุยเรื่องตามสัญญากับ '.$l->company, $note ? ['note' => ['old' => null, 'new' => $note]] : [], $l->workspace_id, 'lead:'.$l->id);
    }

    public function lift(DncEvent $e, string $reason, string $proof): void
    {
        DB::transaction(function () use ($e, $reason, $proof) {
            $u = auth()->user();
            $e->update(['lifted_by' => $u->id, 'lifted_name' => $u->name, 'lifted_at' => now(), 'lift_reason' => $reason, 'lift_proof' => $proof]);
            DB::table('dnc_keys')->where('dnc_event_id', $e->id)->delete();
            if ($e->scope === 'lead' && $e->lead_id && ! DncEvent::where('lead_id', $e->lead_id)->where('scope', 'lead')->whereNull('lifted_at')->exists()) {
                Lead::withTrashed()->whereKey($e->lead_id)->update(['dnc_at' => null, 'contract_ok' => false]);
            }
            $this->recompute($e->workspace_id);
            $this->audit->log('dnc.lift', 'ยกเลิกห้ามติดต่อ '.$e->label, ['reason' => ['old' => null, 'new' => $reason], 'proof' => ['old' => null, 'new' => $proof]], $e->workspace_id, $e->lead_id ? 'lead:'.$e->lead_id : null);
        });
    }

    /** รวมลีด: ประวัติย้ายตาม รายใดรายหนึ่งถูกห้ามไว้ ผลคือห้าม */
    public function merged(Lead $from, Lead $to): void
    {
        DncEvent::where('lead_id', $from->id)->update(['lead_id' => $to->id]);
        if ($from->dnc_at || $to->dnc_at) {
            $to->update(['dnc_at' => $to->dnc_at ?? $from->dnc_at]);
            // เบอร์และอีเมลที่มาจากอีกรายต้องถูกปิดด้วย
            $e = DncEvent::where('lead_id', $to->id)->where('scope', 'lead')->whereNull('lifted_at')->latest('id')->first();
            $to->load('contacts');
            $h = $e ? $this->hashes([$to->phone, ...$to->contacts->pluck('phone')], $to->contacts->pluck('email')->all(), $to->website, $to->company) : [];
            DB::table('dnc_keys')->insertOrIgnore(array_map(fn ($x, $k) => ['workspace_id' => $to->workspace_id, 'dnc_event_id' => $e->id, 'kind' => $k, 'hash' => $x], array_keys($h), $h));
        }
        $this->recompute($to->workspace_id);
    }

    /** ปรับ is_blocked ของผู้ติดต่อทั้งพื้นที่ให้ตรงกับรายชื่อ เบอร์เดียวกันในหลายลีดจึงถูกปิดพร้อมกัน */
    public function recompute(int $ws): void
    {
        $have = DB::table('dnc_keys')->where('workspace_id', $ws)->pluck('hash')->flip()->all();
        $touched = [];
        Contact::where('workspace_id', $ws)->select('id', 'lead_id', 'phone', 'email', 'is_blocked')->chunkById(500, function ($rows) use ($have, &$touched) {
            foreach ([true, false] as $to) {
                $set = $rows->filter(fn ($c) => $c->is_blocked !== $to && $to === (bool) array_intersect_key($this->hashes([$c->phone], [$c->email], null, null, true), $have));
                if ($set->isNotEmpty()) {
                    Contact::whereKey($set->pluck('id'))->toBase()->update(['is_blocked' => $to]);
                    $touched = array_merge($touched, $set->pluck('lead_id')->all());
                }
            }
        });
        Lead::whereKey(array_unique($touched))->get()->each(fn ($l) => $this->leads->refresh($l));
    }
}
