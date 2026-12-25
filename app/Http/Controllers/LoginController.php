<?php

namespace App\Http\Controllers;

use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const TRIES = 5;

    public function __construct(private Audit $audit) {}

    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'string', 'max:120'], 'password' => ['required', 'string', 'max:200']],
            [], ['email' => 'อีเมล', 'password' => 'รหัสผ่าน'],
        );
        $name = mb_strtolower(trim($data['email']));
        $key = 'login:'.sha1($name.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, self::TRIES)) {
            throw ValidationException::withMessages(['email' => 'ลองผิดหลายครั้งเกินไป ลองใหม่ในอีก '.RateLimiter::availableIn($key).' วินาที']);
        }
        if (! Auth::attempt(['email' => $name, 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง']);
        }
        if (! Auth::user()->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'บัญชีนี้ถูกปิดใช้งาน ติดต่อเจ้าของระบบ']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->save();
        $this->audit->log('auth.login', 'เข้าสู่ระบบ');

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->audit->log('auth.logout', 'ออกจากระบบ');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
