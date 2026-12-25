<?php

namespace App\Http\Controllers;

use App\Services\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceSwitchController extends Controller
{
    /** กลับหน้าหลักเสมอ หน้าเดิมอาจเป็นรายการของอีกพื้นที่ซึ่งเปิดต่อไม่ได้ */
    public function __invoke(Request $request, WorkspaceContext $ctx): RedirectResponse
    {
        abort_unless($ctx->select((int) $request->validate(['workspace_id' => ['required', 'integer']])['workspace_id']), 403);

        return redirect()->route('home')->with('success', 'เปิดพื้นที่ '.$ctx->current()->name.' แล้ว');
    }
}
