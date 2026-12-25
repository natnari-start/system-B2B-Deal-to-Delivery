<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\AiRun;
use App\Models\Call;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\DncEvent;
use App\Models\Email;
use App\Models\Fact;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\Source;
use App\Models\Tag;
use App\Models\User;
use App\Models\WebInquiry;
use App\Support\LeadKeys;
use App\Support\Notify\Notifier;
use App\Support\Permissions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LeadService
{
    public function __construct(private WorkspaceContext $ctx, private Audit $audit) {}

    /** คำนวณความพร้อม 5 ข้อใหม่ เรียกทุกครั้งที่ลีด ผู้ติดต่อ หรือสินค้าของลีดเปลี่ยน */
    public function refresh(Lead $l): void
    {
        $l->load('contacts');
        $bits = 0;
        $bits |= $l->industry_id && ($l->about || $l->website) ? 1 : 0;
        $bits |= $l->contacts->contains(fn ($c) => $c->reachable()) ? 2 : 0;
        $bits |= trim((string) $l->note) !== '' || Source::where('lead_id', $l->id)->where('status', 'ok')->exists() || Fact::where('lead_id', $l->id)->solid()->exists() ? 4 : 0;
        $bits |= DB::table('lead_product')->join('products', 'products.id', '=', 'product_id')->where('lead_id', $l->id)->whereNull('products.deleted_at')->exists() ? 8 : 0;
        $bits |= trim((string) $l->opener) !== '' && $l->questionList() ? 16 : 0;
        if ($bits !== $l->ready) {
            Lead::withoutTimestamps(fn () => $l->forceFill(['ready' => $bits])->saveQuietly());
        }
        // หลักฐานเปลี่ยน ความพร้อมของดีลที่อ้างอยู่ต้องเปลี่ยนตาม
        Deal::where('lead_id', $l->id)->has('checks')->get()->each(fn ($d) => app(DealService::class)->recount($d));
    }

    /**
     * ลีดในพื้นที่นี้ที่น่าจะเป็นรายเดียวกัน
     *
     * @return Collection<int, array{lead: Lead, why: string}>
     */
    public function similar(string $company, ?string $website, ?string $phone, ?string $email = null, ?string $phone2 = null, ?int $except = null): Collection
    {
        $c = LeadKeys::company($company);
        $d = LeadKeys::domain($website);
        $p = array_values(array_filter([LeadKeys::phone($phone), LeadKeys::phone($phone2)]));
        $e = $email ? mb_strtolower(trim($email)) : null;

        return Lead::here()->with('owner', 'contacts')->when($except, fn ($q) => $q->whereKeyNot($except))
            ->where(fn ($q) => $q->where('company_key', $c)->when($d, fn ($x) => $x->orWhere('domain', $d))->when($p, fn ($x) => $x->orWhereIn('phone_key', $p))
                ->when($p || $e, fn ($x) => $x->orWhereHas('contacts', fn ($y) => $y->where(fn ($z) => $z->when($p, fn ($k) => $k->whereIn('phone_key', $p))->when($e, fn ($k) => $k->orWhere('email', $e))))))
            ->orderBy('id')->limit(5)->get()
            ->map(fn ($l) => ['lead' => $l, 'why' => match (true) {
                $l->company_key === $c => 'ชื่อบริษัทตรงกัน', $d && $l->domain === $d => 'เว็บไซต์ตรงกัน', $e && $l->contacts->contains('email', $e) => 'อีเมลผู้ติดต่อตรงกัน', default => 'เบอร์โทรตรงกัน',
            }]);
    }

    /** ใช้ของเดิมถ้ามีชื่อนี้แล้ว (ไม่สนตัวพิมพ์เล็กใหญ่) */
    public function named(string $class, string $name): int
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $ws = $this->ctx->id();

        return ($class::where('workspace_id', $ws)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first() ?? $class::firstOrCreate(['workspace_id' => $ws, 'name' => $name]))->id;
    }

    public function industry(?string $name): ?int
    {
        return trim((string) $name) === '' ? null : $this->named(Industry::class, $name);
    }

    /** "ก, ข" → เลขแท็ก @return array<int, int> */
    public function tags(?string $text): array
    {
        $names = array_unique(array_filter(array_map(fn ($t) => mb_substr(trim($t), 0, 80), preg_split('/[,;|\n]/u', (string) $text))));

        return array_map(fn ($n) => $this->named(Tag::class, $n), array_slice(array_values($names), 0, 20));
    }

    /** คนที่รับลีดในพื้นที่นี้ได้ @return array<int, string> */
    public function owners(): array
    {
        $ws = $this->ctx->current();
        $members = $ws ? $ws->users()->where('is_active', true)->get() : collect();

        return $members->filter(fn (User $u) => $u->allowedTo(Permissions::EDIT, $ws->id))->concat(User::where('is_owner', true)->where('is_active', true)->get())
            ->unique('id')->sortBy('name')->pluck('name', 'id')->all();
    }

    public function assign(Lead $l, ?int $to): void
    {
        if ($l->owner_id === $to) {
            return;
        }
        $old = $l->owner?->name;
        if ($l->owner_id) {
            Activity::open()->where('lead_id', $l->id)->where('assignee_id', $l->owner_id)->update(['assignee_id' => $to]); // งานค้างตามไปกับผู้ดูแลใหม่
        } else {
            Activity::open()->where('lead_id', $l->id)->whereNull('assignee_id')->update(['assignee_id' => $to]);
        }
        $l->update(['owner_id' => $to]);
        $l->load('owner');
        $this->audit->log('lead.assign', 'โอนลีด '.$l->company, ['owner_id' => ['old' => $old, 'new' => $l->owner?->name]], $l->workspace_id, 'lead:'.$l->id);
        if ($to) {
            $this->tell($to, [$l]);
        }
    }

    /** แจ้งคนที่ได้รับลีด หลายรายรวมเป็นข้อความเดียว @param array<int, Lead> $leads */
    public function tell(?int $to, array $leads): void
    {
        if (! $to || ! $leads) {
            return;
        }
        $l = reset($leads);
        $n = count($leads);
        $ws = $this->ctx->current();
        Notifier::now('lead', (string) Str::uuid(), $l->workspace_id, $n === 1 ? 'ได้รับมอบหมายลีด '.$l->company : 'ได้รับมอบหมายลีด '.$n.' ราย', $ws->name, $n === 1 ? route('leads.go', $l, false) : route('leads.index', ['owner' => $to], false), $to);
    }

    /** ย้ายทุกอย่างของ $from มาที่ $to ช่องที่ $to ว่างเติมจาก $from แล้วย้าย $from ลงถังขยะ */
    public function merge(Lead $from, Lead $to): void
    {
        DB::transaction(function () use ($from, $to) {
            $have = $to->contacts()->get();
            foreach ($from->contacts()->get() as $c) {
                $same = $have->first(fn (Contact $x) => ($c->phone_key && $x->phone_key === $c->phone_key) || ($c->email && $x->email === $c->email));
                if ($same) {
                    $same->fill(array_filter($c->only(['title', 'role', 'phone', 'email', 'origin']), fn ($v, $k) => $v !== null && $same->$k === null, ARRAY_FILTER_USE_BOTH))->save();
                    foreach ([DncEvent::class, Call::class, Email::class, Activity::class, WebInquiry::class] as $m) {
                        $m::where('contact_id', $c->id)->update(['contact_id' => $same->id]);
                    }
                    // คำไม่อนุญาตชนะเสมอ
                    if ($c->mail_ok === 'no' || ($same->mail_ok === null && $c->mail_ok)) {
                        $same->update(['mail_ok' => $c->mail_ok, 'mail_ok_on' => $c->mail_ok_on]);
                    }
                    $c->delete();
                } else {
                    $c->update(['lead_id' => $to->id, 'is_main' => $have->isEmpty() && $c->is_main]);
                }
            }
            $to->tags()->syncWithoutDetaching($from->tags()->pluck('tags.id'));
            $to->products()->syncWithoutDetaching($from->products()->pluck('products.id'));
            foreach (['industry_id', 'website', 'phone', 'about', 'current_system', 'source', 'source_note', 'opener', 'questions'] as $k) {
                $to->$k ??= $from->$k;
            }
            if ($from->note) {
                $to->note = trim($to->note."\n\nจาก ".$from->company.":\n".$from->note);
            }
            $to->save();
            Source::where('lead_id', $from->id)->update(['lead_id' => $to->id]);
            foreach ([Fact::class, Call::class, Email::class, Activity::class] as $m) {
                $m::where('lead_id', $from->id)->update(['lead_id' => $to->id]);
            }
            WebInquiry::where('lead_id', $from->id)->update(['lead_id' => $to->id, 'new_lead' => false]);
            AiRun::where('lead_id', $from->id)->update(['lead_id' => $to->id]);
            Deal::withTrashed()->where('lead_id', $from->id)->update(['lead_id' => $to->id]);
            app(DoNotContact::class)->merged($from, $to);
            $from->delete();
            $this->refresh($to);
            app(ContactLog::class)->sync($to);
            $this->audit->log('lead.merge', 'รวม '.$from->company.' เข้ากับ '.$to->company, [], $to->workspace_id, 'lead:'.$to->id);
        });
    }
}
