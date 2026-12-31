<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use App\Support\LeadKeys;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** บริษัทลูกค้า 1 ราย ready เก็บเป็นบิตของความพร้อม 5 ข้อ ครบคือ 31 คำนวณใหม่ที่ LeadService::refresh() ที่เดียว */
class Lead extends Model
{
    use InWorkspace, SoftDeletes;

    public const READY = 31;

    /** บิต => [ชื่อ, วิธีทำให้ครบ] */
    public const CHECKS = [
        1 => ['ข้อมูลบริษัท', 'ใส่อุตสาหกรรม และรายละเอียดธุรกิจหรือเว็บไซต์'],
        2 => ['ผู้ติดต่อ', 'มีอย่างน้อย 1 คนที่มีเบอร์หรืออีเมล'],
        4 => ['ข้อมูลอ้างอิง', 'เก็บหลักฐาน อนุมัติแหล่งข้อมูล หรือจดโน้ตอย่างน้อย 1 อย่าง'],
        8 => ['โซลูชัน', 'เลือกสินค้าที่จะคุยอย่างน้อย 1 รายการ'],
        16 => ['บทก่อนโทร', 'เขียนประโยคเปิดสาย และคำถามอย่างน้อย 1 ข้อ'],
    ];

    public const SOURCES = ['web' => 'เว็บไซต์ลูกค้า', 'refer' => 'มีคนแนะนำ', 'event' => 'งานอีเวนต์', 'site' => 'หน้าเว็บของเรา', 'inbound' => 'ลูกค้าติดต่อมา', 'social' => 'โซเชียล', 'old' => 'ลูกค้าเก่า', 'other' => 'อื่น ๆ'];

    public const KINDS = ['company' => 'บริษัท', 'person' => 'บุคคล'];

    public const COMMISSION_COMPANIES = ['compux' => 'compuX'];

    public const COMMISSION_TYPES = ['percent' => 'เปอร์เซ็นต์ (%)', 'amount' => 'จำนวนเงิน (บาท)'];

    protected $fillable = ['workspace_id', 'company', 'lead_kind', 'facebook_post_url', 'facebook_profile_url', 'line_contact', 'industry_id', 'website', 'phone', 'province', 'about', 'current_system', 'source', 'source_note', 'status', 'owner_id', 'note', 'opener', 'questions', 'created_by', 'dnc_at', 'contract_ok', 'commission_company', 'commission_type', 'commission_value'];

    protected $casts = ['dnc_at' => 'datetime', 'touched_at' => 'datetime', 'follow_on' => 'date', 'contract_ok' => 'boolean', 'commission_value' => 'decimal:2'];

    protected $attributes = ['status' => 'new', 'ready' => 0, 'dnc_at' => null, 'touched_at' => null, 'follow_on' => null, 'follow_kind' => null, 'next_step' => null, 'contract_ok' => false];

    protected static function booted(): void
    {
        static::saving(function (self $l) {
            $l->company_key = LeadKeys::company($l->company);
            $l->phone_key = LeadKeys::phone($l->phone);
            $l->domain = LeadKeys::domain($l->website);
        });
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderByDesc('is_main')->orderBy('id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class)->latest('id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class)->latest('id');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(WebInquiry::class)->where('is_spam', false)->latest('id');
    }

    public function calls(): HasMany
    {
        return $this->hasMany(Call::class)->orderByDesc('called_at')->orderByDesc('id');
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class)->latest('id');
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class)->latest('id');
    }

    /** ลีดที่ทำงานต่อได้: ยังไม่จบ และไม่ถูกห้ามติดต่อ */
    public function scopeOpen(Builder $q): void
    {
        $q->whereNull('dnc_at')->whereIn('status', ['new', 'talking']);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'lead_tag')->orderBy('name');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'lead_product')->withTrashed();
    }

    public function isPerson(): bool
    {
        return $this->lead_kind === 'person';
    }

    public function isReady(): bool
    {
        return $this->ready === self::READY && ! $this->dnc_at;
    }

    public function score(): int
    {
        return substr_count(decbin($this->ready), '1');
    }

    /** @return array<int, string> */
    public function questionList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $this->questions))));
    }

    /** ดูแลทั้งทีมแก้ได้ทุกราย เซลส์แก้ได้เฉพาะที่ตัวเองดูแล */
    public function editableBy(User $u): bool
    {
        return $u->can(Permissions::MANAGE) || ($u->can(Permissions::EDIT) && $this->owner_id === $u->id);
    }
}
