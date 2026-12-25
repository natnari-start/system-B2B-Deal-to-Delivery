<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/** คุยกับ OpenRouter ที่เดียว ทุกคำขอบังคับใช้ผู้ให้บริการที่ไม่เก็บข้อความ และรองรับคำตอบตามรูปแบบ */
class OpenRouter
{
    public static function key(): ?string
    {
        $v = setting('ai.key');

        return $v === null ? null : rescue(fn () => Crypt::decryptString($v), null, false);
    }

    public static function on(): bool
    {
        return setting('ai.on', '1') === '1' && setting('ai.model') !== null && self::key() !== null;
    }

    /** @return array{label: string, left: ?float} */
    public function check(string $key): array
    {
        $d = $this->ok($this->http($key, 15)->get('/key'))->json('data') ?? [];

        return ['label' => (string) ($d['label'] ?? ''), 'left' => isset($d['limit_remaining']) && is_numeric($d['limit_remaining']) ? (float) $d['limit_remaining'] : null];
    }

    /**
     * โมเดลที่ผู้ให้บริการไม่เก็บข้อความ และตอบตามรูปแบบที่กำหนดได้ ราคาเป็นดอลลาร์ต่อล้านโทเค็น
     *
     * @return array<string, array{name: string, in: float, out: float, max: string, reason: bool}>
     */
    public function models(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('ai.models');
        }
        if ($c = Cache::get('ai.models')) {
            return $c;
        }
        $out = [];
        foreach ((array) $this->ok($this->http(null, 25)->get('/endpoints/zdr'))->json('data') as $e) {
            $has = (array) ($e['supported_parameters'] ?? []);
            $id = (string) ($e['model_id'] ?? '');
            $max = in_array('max_tokens', $has, true) ? 'max_tokens' : (in_array('max_completion_tokens', $has, true) ? 'max_completion_tokens' : '');
            if (! preg_match('#^[a-z0-9~._\-]+/[a-z0-9~._:\-]+$#i', $id) || ! in_array('structured_outputs', $has, true) || $max === '') {
                continue;
            }
            $m = ['name' => trim((string) ($e['model_name'] ?? $id)), 'in' => round((float) ($e['pricing']['prompt'] ?? 0) * 1e6, 3), 'out' => round((float) ($e['pricing']['completion'] ?? 0) * 1e6, 3), 'max' => $max, 'reason' => in_array('reasoning', $has, true)];
            if (! isset($out[$id]) || $m['in'] < $out[$id]['in']) {
                $out[$id] = $m;
            }
        }
        if (! $out) {
            throw new AiFailed('อ่านรายชื่อโมเดลไม่ได้ ลองใหม่อีกครั้ง');
        }
        uasort($out, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        Cache::put('ai.models', $out, now()->addDay());

        return $out;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{data: array, in: int, out: int, cost: int} cost เป็นล้านส่วนของดอลลาร์
     */
    public function ask(string $model, array $messages, array $schema, int $max): array
    {
        $body = [
            'model' => $model, 'messages' => $messages, 'stream' => false,
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'answer', 'strict' => true, 'schema' => $schema]],
            'provider' => ['zdr' => true, 'data_collection' => 'deny', 'require_parameters' => true],
            setting('ai.max_param', 'max_tokens') => $max,
        ];
        if (setting('ai.reason') === '1') {
            $body['reasoning'] = ['effort' => 'low'];
        }
        $r = $this->ok($this->http(self::key() ?? throw new AiFailed('ยังไม่ได้ใส่คีย์ AI'), 90)->post('/chat/completions', $body));
        $u = (array) $r->json('usage');
        $spent = ['in' => (int) ($u['prompt_tokens'] ?? 0), 'out' => (int) ($u['completion_tokens'] ?? 0), 'cost' => (int) round((float) ($u['cost'] ?? 0) * 1e6)];
        $c = $r->json('choices.0') ?? [];
        // ผู้ให้บริการล้มกลางทางยังตอบรหัส 200 ต้องดูในเนื้อหาด้วย
        if ($r->json('error') || isset($c['error'])) {
            throw new AiSpent('ผู้ให้บริการ AI ขัดข้องกลางทาง ลองใหม่อีกครั้ง', $spent);
        }
        if (($c['finish_reason'] ?? '') === 'length') {
            throw new AiSpent('AI ตอบยาวเกินกำหนดจนข้อความขาด ลองใหม่ หรือให้เจ้าของระบบเปลี่ยนโมเดล', $spent);
        }
        $text = trim((string) (is_string($c['message']['content'] ?? null) ? $c['message']['content'] : ''));
        $text = (string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);
        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw new AiSpent('AI ตอบไม่ตรงรูปแบบที่ระบบอ่านได้ ลองใหม่อีกครั้ง', $spent);
        }

        return ['data' => $data] + $spent;
    }

    private function http(?string $key, int $seconds): PendingRequest
    {
        $h = Http::baseUrl(rtrim((string) config('dealone.ai_url'), '/'))->withHeaders(['X-Title' => 'DealOne'])->acceptJson()->withoutRedirecting()->connectTimeout(6)->timeout($seconds);

        return $key === null ? $h : $h->withToken($key);
    }

    private function ok(Response $r): Response
    {
        if ($r->successful()) {
            return $r;
        }
        throw new AiFailed(match ($r->status()) {
            400, 404 => 'โมเดลที่ตั้งไว้ใช้กับงานนี้ไม่ได้ ให้เจ้าของระบบเลือกโมเดลอื่น',
            401 => 'คีย์ AI ใช้ไม่ได้ ให้เจ้าของระบบใส่คีย์ใหม่',
            402 => 'เครดิต AI หมด ให้เจ้าของระบบเติมที่ OpenRouter',
            403 => 'OpenRouter ไม่รับคำขอนี้ ตรวจสิทธิ์ของคีย์',
            408, 504, 524 => 'AI ตอบช้าเกินไป ลองใหม่อีกครั้ง',
            429 => 'เรียก AI ถี่เกินไป รอ 1 นาทีแล้วลองใหม่',
            503 => 'ตอนนี้ไม่มีผู้ให้บริการที่ไม่เก็บข้อความสำหรับโมเดลนี้ ลองใหม่ หรือเลือกโมเดลอื่น',
            default => 'AI ใช้ไม่ได้ชั่วคราว (รหัส '.$r->status().') ลองใหม่ภายหลัง',
        });
    }

    /** เรียกแล้วแปลงปัญหาการเชื่อมต่อเป็นข้อความที่คนอ่านได้ */
    public static function safe(\Closure $do): mixed
    {
        try {
            return $do();
        } catch (ConnectionException) {
            throw new AiFailed('ต่อกับ AI ไม่ได้หรือรอนานเกินไป ลองใหม่อีกครั้ง');
        }
    }
}
