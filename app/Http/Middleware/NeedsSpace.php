<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;

/** หน้างานขายต้องมีพื้นที่ทำงานเปิดอยู่ บัญชีที่ยังไม่มีพื้นที่กลับไปหน้าหลักซึ่งบอกว่าต้องทำอะไร */
class NeedsSpace
{
    public function handle(Request $request, Closure $next)
    {
        if (! app(WorkspaceContext::class)->current()) {
            return $request->expectsJson() ? response()->json(['ok' => false, 'message' => 'ยังไม่ได้อยู่ในพื้นที่ทำงานใด'], 409) : redirect()->route('home');
        }

        return $next($request);
    }
}
