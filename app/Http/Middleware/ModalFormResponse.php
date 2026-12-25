<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * ฟอร์มในหน้าต่าง modal ส่งแบบ fetch พร้อม header X-SB-Modal
 * - บันทึกสำเร็จ (redirect) ตอบ {redirect: url} ให้หน้าเว็บไปต่อเอง ข้อความ flash ยังอยู่ครบ
 * - ผิดพลาดที่ controller ส่งกลับด้วย back()->withErrors() หรือ ->with('error') ตอบ 422
 *   หน้าต่างจึงเปิดค้างไว้ ข้อมูลที่กรอกไม่หาย
 * ValidationException (422 JSON เพราะคำขอส่ง Accept: application/json) แปลงเป็น 200 + ok=false
 */
class ModalFormResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->headers->has('X-SB-Modal')) {
            return $response;
        }

        // ตรวจข้อมูลไม่ผ่าน: ตอบ 200 พร้อม ok=false ให้ console ของเบราว์เซอร์ไม่ขึ้นแดง
        if ($response instanceof JsonResponse && $response->getStatusCode() === 422) {
            return new JsonResponse(['ok' => false] + (array) $response->getData(true));
        }

        if (! $response instanceof RedirectResponse) {
            return $response;
        }

        $session = $request->session();
        $bag = $session->get('errors');
        $errors = $bag instanceof ViewErrorBag ? $bag->getBag('default')->messages() : [];
        $error = $session->get('error');

        if ($errors || ($error && ! $session->has('success'))) {
            $session->forget(['errors', 'error']);

            return new JsonResponse([
                'ok' => false,
                'message' => $error ?: (collect($errors)->flatten()->first() ?? 'บันทึกไม่สำเร็จ'),
                'errors' => (object) $errors,
            ]);
        }

        return new JsonResponse(['ok' => true, 'redirect' => $response->getTargetUrl()]);
    }
}
