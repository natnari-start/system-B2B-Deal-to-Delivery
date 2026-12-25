<?php

use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\InstallGate;
use App\Http\Middleware\ModalFormResponse;
use App\Http\Middleware\RunWebCron;
use App\Http\Middleware\StorefrontOpen;
use App\Support\Storefront;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->authenticateSessions(); // เปลี่ยนรหัสผ่านแล้วเครื่องอื่นหลุดจากระบบ
        // ตัวติดตั้ง: ยังไม่ติดตั้งไป /install โค้ดใหม่กว่าฐานข้อมูลไป /update
        $middleware->web(prepend: [InstallGate::class], append: [ModalFormResponse::class, RunWebCron::class]);
        $middleware->validateCsrfTokens(except: ['hooks/line', 'stop/*']); // LINE ใช้ลายเซ็นแทน / ปุ่มเลิกรับของ Gmail กดจากนอกระบบ ใช้รหัสในลิงก์แทน
        // เชื่อเฉพาะ header ที่บอกว่าเป็น https ไม่เชื่อ X-Forwarded-For เพราะใครก็ปลอม IP หลบการจำกัดจำนวนครั้งได้
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT);
        $middleware->alias(['ready' => EnsureAccountReady::class, 'web.open' => StorefrontOpen::class]);
        // เปิดโดเมนเฉย ๆ โดยไม่ได้เข้าสู่ระบบ เห็นหน้าเว็บถ้าเปิดไว้
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('/') && rescue(fn () => Storefront::on(), false, false) ? route('shop.index') : url('/login'));
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            $text = 'ทำรายการถี่เกินไป ลองใหม่ในอีก '.($e->getHeaders()['Retry-After'] ?? 60).' วินาที';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $text], 429, $e->getHeaders())
                : response()->view('errors.page', ['code' => '429', 'title' => 'ทำรายการถี่เกินไป', 'text' => $text, 'icon' => 'stopwatch'], 429, $e->getHeaders());
        });
    })->create();
