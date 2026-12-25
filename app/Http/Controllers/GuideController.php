<?php

namespace App\Http\Controllers;

use App\Support\Guide;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function index(Request $request): View
    {
        $groups = Guide::grouped();
        // ค้นถึงเนื้อหาในหัวข้อ ไม่ใช่แค่ชื่อ
        $text = collect($groups)->flatMap(fn ($g) => $g['items'])->mapWithKeys(fn ($t) => [$t['key'] => mb_strtolower(preg_replace('/\s+/u', ' ', $t['title'].' '.$t['kw'].' '.html_entity_decode(strip_tags(view('guide.topics.'.$t['key'])->render()))))])->all();

        return view('guide.index', ['groups' => $groups, 'text' => $text, 'path' => Guide::path($request->user())]);
    }

    public function show(string $topic): View
    {
        abort_unless(Guide::can($topic), 404);
        $all = Guide::topics();
        $keys = array_keys($all);
        $i = array_search($topic, $keys, true);

        return view('guide.show', ['t' => $all[$topic], 'groups' => Guide::grouped(), 'roles' => Guide::roles($topic), 'prev' => $i > 0 ? $all[$keys[$i - 1]] : null, 'next' => isset($keys[$i + 1]) ? $all[$keys[$i + 1]] : null]);
    }
}
