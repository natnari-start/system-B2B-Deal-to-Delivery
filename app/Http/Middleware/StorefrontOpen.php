<?php

namespace App\Http\Middleware;

use App\Support\Storefront;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** หน้าเว็บปิดอยู่: ลูกค้าเห็นหน้าแจ้ง คนที่แก้แคตตาล็อกได้เปิดดูตัวอย่างได้ก่อนเปิดจริง */
class StorefrontOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Storefront::on() || Storefront::preview($request->user())) {
            return $next($request);
        }

        return $request->expectsJson() ? response()->json(['ok' => false, 'message' => 'หน้าเว็บปิดอยู่'], 404)
            : response()->view('errors.page', ['code' => '404', 'title' => 'ยังไม่เปิดให้ชม', 'text' => 'หน้าเว็บนี้ยังไม่ได้เปิดใช้', 'icon' => 'shop'], 404);
    }
}
