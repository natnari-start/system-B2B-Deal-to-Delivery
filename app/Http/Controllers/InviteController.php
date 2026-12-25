<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Services\Audit;
use App\Services\WorkspaceContext;
use App\Support\Notify\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/** หน้ารับคำเชิญ คนที่มีบัญชีแล้วต้องเข้าสู่ระบบด้วยอีเมลเดียวกับที่ถูกเชิญ */
class InviteController extends Controller
{
    public function show(Request $request, string $token)
    {
        $i = Invitation::byToken($token);
        if (! $i?->usable()) {
            return $this->page('auth.invite-gone', ['state' => $i?->state()], 410);
        }
        $mine = $request->user()?->email === $i->email;
        $known = User::where('email', $i->email)->exists();
        if ($known && ! $request->user()) {
            $request->session()->put('url.intended', route('invite.show', $token));
        }

        return $this->page('auth.invite', ['i' => $i, 'token' => $token, 'mine' => $mine, 'known' => $known, 'other' => $request->user() && ! $mine]);
    }

    public function accept(Request $request, string $token, WorkspaceContext $ctx, Audit $audit)
    {
        $i = Invitation::byToken($token);
        if (! $i?->usable()) {
            return $this->page('auth.invite-gone', ['state' => $i?->state()], 410);
        }
        $user = $request->user();
        if ($user ? $user->email !== $i->email : User::where('email', $i->email)->exists()) {
            return redirect()->route('invite.show', $token);
        }
        $data = $user ? null : $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($i, $user, $data) {
            // แก้สถานะก่อน คำขอที่มาพร้อมกันจึงได้ไปแค่คำขอเดียว
            if (! Invitation::whereKey($i->id)->where('token_hash', $i->token_hash)->open()->update(['accepted_at' => now()])) {
                return null;
            }
            $user ??= User::create($data + ['email' => $i->email]);
            $user->workspaces()->syncWithoutDetaching([$i->workspace_id => ['role_id' => $i->role_id]]);

            return $user;
        });
        if (! $user) {
            return $this->page('auth.invite-gone', ['state' => 'accepted'], 410);
        }
        if (! $request->user()) {
            Auth::login($user);
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->save();
        }
        $ctx->forget();
        $ctx->select($i->workspace_id);
        $audit->log('team.join', $user->name.' เข้าร่วมเป็น'.$i->role->label, [], $i->workspace_id);
        Notifier::now('member', (string) $i->id, $i->workspace_id, $user->name.' เข้าร่วมทีมแล้ว', $i->workspace->name.' บทบาท '.$i->role->label, route('settings.team.index', [], false));

        return redirect()->route('home')->with('success', 'ยินดีต้อนรับสู่ '.$i->workspace->name);
    }

    /** ลิงก์มีรหัสอยู่ในตัว ห้ามจำหน้าและห้ามส่งต่อใน referrer */
    private function page(string $view, array $data, int $status = 200)
    {
        return response()->view($view, $data, $status)->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }
}
