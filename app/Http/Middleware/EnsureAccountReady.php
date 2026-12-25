<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** บัญชีที่ถูกปิดออกจากระบบทันที และบัญชีที่ได้รหัสชั่วคราวต้องตั้งรหัสใหม่ก่อนใช้งาน */
class EnsureAccountReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'บัญชีนี้ถูกปิดใช้งาน'], 401)
                : redirect()->route('login')->with('error', 'บัญชีนี้ถูกปิดใช้งาน ติดต่อเจ้าของระบบ');
        }

        if ($user->must_change_password && ! $request->routeIs('account', 'account.password', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'ตั้งรหัสผ่านใหม่ก่อนใช้งาน'], 403)
                : redirect()->route('account')->with('warning', 'ตั้งรหัสผ่านใหม่ก่อนเริ่มใช้งาน');
        }

        return $next($request);
    }
}
