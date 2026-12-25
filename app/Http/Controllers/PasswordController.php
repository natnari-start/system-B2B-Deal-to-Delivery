<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Audit;
use App\Services\Email\Postman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** ลืมรหัสผ่าน ตอบเหมือนกันทุกกรณี คนนอกจึงใช้หน้านี้หาไม่ได้ว่าอีเมลไหนมีบัญชี */
class PasswordController extends Controller
{
    public function ask()
    {
        return view('auth.forgot', ['on' => Postman::on()]);
    }

    public function send(Request $request)
    {
        $email = mb_strtolower(trim($request->validate(['email' => ['required', 'email', 'max:120']])['email']));
        if (Postman::on()) {
            // ส่งหลังตอบหน้าเว็บแล้ว เวลาตอบจึงไม่บอกใบ้ว่ามีบัญชีหรือไม่
            app()->terminating(fn () => rescue(fn () => Broker::sendResetLink(['email' => $email, 'is_active' => true])));
        }

        return back()->with('sent', true);
    }

    public function show(Request $request, string $token)
    {
        return response()->view('auth.reset', ['token' => $token, 'email' => (string) $request->query('email')])->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function save(Request $request, Audit $audit)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:120'], 'password' => ['required', 'confirmed', Password::min(8)]]);
        $data['email'] = mb_strtolower(trim($data['email']));
        $r = Broker::reset(['email' => $data['email'], 'is_active' => true, 'password' => $data['password'], 'token' => $data['token']], function (User $u, string $password) use ($audit) {
            $u->forceFill(['password' => $password, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
            $audit->log('user.password', 'ตั้งรหัสผ่านใหม่จากลิงก์: '.$u->name);
        });
        if ($r !== Broker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => 'ลิงก์นี้ใช้ไม่ได้หรือหมดอายุแล้ว ขอลิงก์ใหม่อีกครั้ง']);
        }

        return redirect()->route('login')->with('done', 'ตั้งรหัสผ่านใหม่แล้ว เข้าสู่ระบบได้เลย');
    }
}
