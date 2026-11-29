<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = mb_strtolower(trim($credentials['email']));
        $ip = $request->ip() ?: 'unknown';
        $emailKey = $this->emailKey($email, $ip);
        $ipKey = $this->ipKey($ip);
        $maxAttempts = (int) config('login.max_attempts', 5);
        $ipMaxAttempts = (int) config('login.ip_max_attempts', 20);
        $cooldown = (int) config('login.cooldown_minutes', 15) * 60;
        $ipCooldown = (int) config('login.ip_cooldown_minutes', 15) * 60;

        if (RateLimiter::tooManyAttempts($emailKey, $maxAttempts) || RateLimiter::tooManyAttempts($ipKey, $ipMaxAttempts)) {
            $wait = max(RateLimiter::availableIn($emailKey), RateLimiter::availableIn($ipKey));
            $this->activity->log('login_locked', 'Percobaan masuk untuk '.$email.' ditolak karena batas percobaan terlampaui.', [
                'user' => null,
                'actor_name' => $email,
                'actor_role' => 'Pengunjung',
                'subject_type' => 'auth',
                'subject_label' => $email,
                'notify' => false,
            ]);

            return $this->loginError($request, 'Terlalu banyak percobaan masuk. Coba lagi dalam '.$this->waitText($wait).'.', 0, $wait);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($emailKey, $cooldown);
            RateLimiter::hit($ipKey, $ipCooldown);
            $remaining = max(0, min(
                $maxAttempts - RateLimiter::attempts($emailKey),
                $ipMaxAttempts - RateLimiter::attempts($ipKey)
            ));
            $wait = RateLimiter::availableIn($emailKey);
            $message = 'Email atau kata sandi salah.';
            if ($remaining === 0) {
                $message .= ' Coba lagi dalam '.$this->waitText($wait).'.';
            }
            $this->activity->log('login_failed', 'Percobaan masuk gagal untuk '.$email.'. Sisa percobaan: '.$remaining.'.', [
                'user' => null,
                'actor_name' => $email,
                'actor_role' => 'Pengunjung',
                'subject_type' => 'auth',
                'subject_label' => $email,
                'notify' => false,
            ]);

            return $this->loginError($request, $message, $remaining, $remaining === 0 ? $wait : 0);
        }

        RateLimiter::clear($emailKey);
        RateLimiter::clear($ipKey);

        if (! auth()->user()->is_active) {
            $this->activity->log('login_failed', 'Masuk ditolak karena akun '.$email.' dinonaktifkan.', [
                'subject_type' => 'auth',
                'subject_label' => $email,
                'notify' => false,
            ]);
            Auth::logout();

            return $this->loginError($request, 'Akun Anda dinonaktifkan. Hubungi redaksi.', $maxAttempts, 0);
        }

        $request->session()->regenerate();
        auth()->user()->update(['last_login_at' => now()]);
        $this->activity->log('login_success', auth()->user()->name.' berhasil masuk ke panel redaksi.', [
            'subject_type' => 'auth',
            'subject_label' => auth()->user()->email,
            'notify' => false,
        ]);

        if (auth()->user()->must_change_password) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended('/admin');
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $this->activity->log('logout', $user->name.' keluar dari panel redaksi.', [
                'user' => $user,
                'subject_type' => 'auth',
                'subject_label' => $user->email,
                'notify' => false,
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function emailKey(string $email, string $ip): string
    {
        return 'login:email:'.sha1($email.'|'.$ip);
    }

    private function ipKey(string $ip): string
    {
        return 'login:ip:'.sha1($ip);
    }

    private function loginError(Request $request, string $message, int $remaining, int $wait)
    {
        return back()
            ->withErrors(['email' => $message])
            ->withInput($request->only('email', 'remember'))
            ->with([
                'login_remaining' => $remaining,
                'login_wait' => $wait,
            ]);
    }

    private function waitText(int $seconds): string
    {
        if ($seconds >= 60) {
            return ((int) ceil($seconds / 60)).' menit';
        }

        return max(1, $seconds).' detik';
    }
}
