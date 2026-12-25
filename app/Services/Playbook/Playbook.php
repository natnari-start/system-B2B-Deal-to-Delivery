<?php

namespace App\Services\Playbook;

use App\Models\Deal;
use App\Models\PlaybookBlocker;
use App\Models\PlaybookSection;
use App\Models\PlaybookVersion;
use App\Models\Workspace;
use App\Services\Audit;
use App\Services\WorkspaceContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** ร่าง เผยแพร่ และย้อนฉบับ ฉบับที่เผยแพร่แล้วไม่มีทางไหนแก้ได้ แผนเก่าจึงเปิดของเดิมได้เสมอ */
class Playbook
{
    public const CHARS = 30_000;

    public function __construct(private WorkspaceContext $ctx, private Audit $audit) {}

    /** ฉบับที่ใช้อยู่ พื้นที่ที่ยังไม่เคยมี ได้ฉบับตั้งต้น */
    public function live(?int $ws = null): PlaybookVersion
    {
        $ws ??= $this->ctx->id();

        // จำไว้ภายในคำขอเดียว หน้าเดียวใช้หลายจุด
        $memo = request()->attributes;
        if (! $memo->has('playbook.'.$ws)) {
            $memo->set('playbook.'.$ws, $this->newest($ws) ?? $this->seed($ws));
        }

        return $memo->get('playbook.'.$ws);
    }

    private function newest(int $ws): ?PlaybookVersion
    {
        return PlaybookVersion::where('workspace_id', $ws)->where('no', '>', 0)->with('sections', 'blockers')->orderByDesc('no')->first();
    }

    private function seed(int $ws): PlaybookVersion
    {
        try {
            DB::transaction(function () use ($ws) {
                $v = PlaybookVersion::create(['workspace_id' => $ws, 'no' => 1, 'origin' => 'system', 'published_at' => now()]);
                foreach (array_keys(PlaybookVersion::SECTIONS) as $k) {
                    $v->sections()->create(['item' => $k, 'body' => trim((string) file_get_contents(resource_path('playbook/'.$k.'.md')))]);
                }
                foreach (require resource_path('playbook/blockers.php') as $k => $b) {
                    $v->blockers()->create(['item' => $k] + $b);
                }
            });
        } catch (UniqueConstraintViolationException) {
            // อีกคนเปิดพร้อมกันและใส่ให้แล้ว
        }

        return $this->newest($ws);
    }

    public function no(int $no): ?PlaybookVersion
    {
        return $no > 0 ? PlaybookVersion::here()->where('no', $no)->with('sections', 'blockers', 'author')->first() : null;
    }

    public function draft(): ?PlaybookVersion
    {
        return PlaybookVersion::here()->where('no', 0)->with('sections', 'blockers', 'author')->first();
    }

    /** เปิดร่างจากฉบับที่ใช้อยู่ มีร่างอยู่แล้วใช้ร่างเดิม */
    public function start(string $origin = 'edit'): PlaybookVersion
    {
        if ($d = $this->draft()) {
            return $d;
        }
        try {
            $this->clone($this->live(), 0, ['origin' => $origin]);
            $this->audit->log('playbook.draft', 'เริ่มร่างคู่มือขาย', [], $this->ctx->id());
        } catch (UniqueConstraintViolationException) {
            // มีคนเปิดร่างพร้อมกัน ใช้ร่างเดียวกัน
        }

        return $this->draft();
    }

    private function clone(PlaybookVersion $from, int $no, array $with): PlaybookVersion
    {
        return DB::transaction(function () use ($from, $no, $with) {
            $v = PlaybookVersion::create($with + ['workspace_id' => $this->ctx->id(), 'no' => $no, 'base_no' => $this->live()->no, 'created_by' => auth()->id()]);
            foreach ($from->sections as $s) {
                $v->sections()->create($s->only(['item', 'body', 'source_url']));
            }
            foreach ($from->blockers as $b) {
                $v->blockers()->create($b->only(['item', ...PlaybookBlocker::FIELDS]));
            }

            return $v;
        });
    }

    /** บันทึกเมื่อยังเป็นรุ่นที่ผู้ใช้เปิดไว้ @return bool false = มีคนแก้ไปก่อน */
    public function save(PlaybookSection|PlaybookBlocker $row, int $rev, array $v): bool
    {
        $class = $row::class;
        // ร่างเท่านั้น ฉบับที่เผยแพร่แล้วไม่ถูกแตะ
        $ok = $class::whereKey($row->id)->where('rev', $rev)->whereIn('playbook_version_id', PlaybookVersion::where('no', 0)->select('id'))->update($v + ['rev' => $rev + 1]);

        return $ok === 1;
    }

    public function publish(?string $note): PlaybookVersion
    {
        return DB::transaction(function () use ($note) {
            Workspace::whereKey($this->ctx->id())->lockForUpdate()->first();
            $d = $this->draft() ?? throw new PlaybookFailed('ไม่มีร่างให้เผยแพร่ อาจมีคนเผยแพร่ไปแล้ว');
            request()->attributes->remove('playbook.'.$this->ctx->id());
            $live = $this->live();
            foreach (PlaybookVersion::SECTIONS as $k => $s) {
                if (trim((string) $d->sections->firstWhere('item', $k)?->body) === '') {
                    throw new PlaybookFailed('หมวด'.$s[0].'ยังว่างอยู่');
                }
            }
            if (! $d->changedFrom($live)) {
                throw new PlaybookFailed('ร่างยังเหมือนฉบับที่ใช้อยู่ทุกหมวด ยังไม่มีอะไรให้เผยแพร่');
            }
            $d->update(['no' => $live->no + 1, 'note' => $note, 'published_at' => now(), 'created_by' => auth()->id()]);
            request()->attributes->remove('playbook.'.$this->ctx->id());
            $this->audit->log('playbook.publish', 'เผยแพร่คู่มือขายฉบับที่ '.$d->no.($note ? ': '.$note : ''), [], $this->ctx->id());

            return $d;
        });
    }

    public function discard(): void
    {
        if ($d = $this->draft()) {
            $d->delete();
            $this->audit->log('playbook.discard', 'ทิ้งร่างคู่มือขาย', [], $this->ctx->id());
        }
    }

    /** ย้อนโดยเผยแพร่เนื้อหาเดิมเป็นเลขใหม่ ประวัติจึงไม่หาย */
    public function restore(int $no): PlaybookVersion
    {
        return DB::transaction(function () use ($no) {
            Workspace::whereKey($this->ctx->id())->lockForUpdate()->first();
            request()->attributes->remove('playbook.'.$this->ctx->id());
            $live = $this->live();
            $old = $this->no($no) ?? throw new PlaybookFailed('ไม่พบฉบับที่ '.$no);
            if ($old->no === $live->no) {
                throw new PlaybookFailed('ฉบับนี้ใช้อยู่แล้ว');
            }
            if ($this->draft()) {
                throw new PlaybookFailed('มีร่างค้างอยู่ เผยแพร่หรือทิ้งร่างก่อน แล้วค่อยย้อนฉบับ');
            }
            $v = $this->clone($old, $live->no + 1, ['origin' => 'restore', 'note' => 'ย้อนไปใช้ฉบับที่ '.$no, 'published_at' => now()]);
            request()->attributes->remove('playbook.'.$this->ctx->id());
            $this->audit->log('playbook.publish', 'ย้อนคู่มือขายไปใช้ฉบับที่ '.$no.' เป็นฉบับที่ '.$v->no, [], $this->ctx->id());

            return $v;
        });
    }

    /**
     * ดึงทุกหน้าให้ครบก่อน แล้วค่อยเขียนลงร่างครั้งเดียว หน้าไหนพลาดร่างและฉบับที่ใช้อยู่ไม่เปลี่ยน
     *
     * @param  array<string, string>  $links  หมวด => ลิงก์
     * @return array<string, int> หมวด => จำนวนชิ้นที่ไม่ได้มา
     */
    public function import(array $links, Notion $notion): array
    {
        $got = [];
        foreach ($links as $k => $url) {
            $name = PlaybookVersion::SECTIONS[$k][0];
            try {
                $p = $notion->page(Notion::pageId($url));
            } catch (PlaybookFailed $e) {
                throw new PlaybookFailed('หมวด'.$name.': '.$e->getMessage());
            }
            if ($p['text'] === '') {
                throw new PlaybookFailed('หมวด'.$name.': หน้านี้ไม่มีข้อความ');
            }
            if (mb_strlen($p['text']) > self::CHARS) {
                throw new PlaybookFailed('หมวด'.$name.': ยาวเกิน '.number_format(self::CHARS).' ตัวอักษร');
            }
            $got[$k] = $p;
        }
        DB::transaction(function () use ($got, $links) {
            $d = $this->start('notion');
            $d->update(['origin' => 'notion']);
            foreach ($got as $k => $p) {
                $s = $d->sections->firstWhere('item', $k);
                $s->update(['body' => $p['text'], 'source_url' => $links[$k], 'rev' => $s->rev + 1]);
            }
        });
        $this->audit->log('playbook.import', 'นำเข้าคู่มือขายจาก Notion '.count($got).' หมวดเป็นร่าง', [], $this->ctx->id());

        return array_map(fn ($p) => $p['lost'], $got);
    }

    /** คัดลอกฉบับที่ใช้อยู่ของพื้นที่อื่นมาเป็นร่าง */
    public function copyFrom(Workspace $w): void
    {
        if ($this->draft()) {
            throw new PlaybookFailed('มีร่างค้างอยู่ เผยแพร่หรือทิ้งร่างก่อน');
        }
        $this->clone($this->live($w->id), 0, ['origin' => 'copy']);
        $this->audit->log('playbook.draft', 'คัดลอกคู่มือขายของ '.$w->name.' มาเป็นร่าง', [], $this->ctx->id());
    }

    /** แนวทางตามจุดติดสำหรับฟอร์มแผน @return array<string, array> */
    public function guides(PlaybookVersion $v): array
    {
        return $v->blockers->filter(fn ($b) => isset(Deal::BLOCKERS[$b->item]))->mapWithKeys(fn ($b) => [$b->item => $b->only(['approach', 'next_step', 'next_type']) + ['review_on' => $b->reviewOn()]])->all();
    }
}
