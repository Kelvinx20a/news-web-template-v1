@extends('layouts.auth')

@section('content')
@php
    $maxAttempts = (int) config('login.max_attempts', 5);
    $remaining = max(0, min($maxAttempts, (int) session('login_remaining', $maxAttempts)));
    $wait = max(0, (int) session('login_wait', 0));
    $locked = $wait > 0;
@endphp
<div class="auth-shell" x-data="loginForm()">
    <aside class="auth-story" aria-label="Tentang panel KRONIKA">
        <img
            class="auth-story-photo"
            src="{{ asset('images/auth/newsroom.jpg') }}"
            alt=""
            aria-hidden="true"
            width="1920"
            height="1080"
            fetchpriority="high"
            decoding="async"
        >
        <span class="auth-story-overlay" aria-hidden="true"></span>
        <span class="auth-story-glow" aria-hidden="true"></span>
        <span class="auth-story-arc" aria-hidden="true"></span>

        <div class="auth-story-brand">
            <span class="auth-mark" aria-hidden="true">K</span>
            <div>
                <p class="auth-brand">KRONIKA</p>
                <p class="auth-brand-sub">PANEL REDAKSI</p>
            </div>
        </div>

        <div class="auth-story-main">
            <h1 class="auth-headline">Ruang Kerja Redaksi<br>dalam <span class="auth-headline-accent">Satu Platform</span></h1>
            <span class="auth-rule" aria-hidden="true"></span>
            <p class="auth-lede">Kelola artikel, video, iklan, dan penerbitan dalam satu ruang kerja yang terintegrasi.</p>

            <ul class="auth-features">
                <li>
                    <span class="auth-feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7.5A2.5 2.5 0 0 0 5 5.5v13A2.5 2.5 0 0 0 7.5 21h9a2.5 2.5 0 0 0 2.5-2.5V8z"/><path d="M14 3v5h5"/><path d="m9 14.5 2 2 4-4"/></svg>
                    </span>
                    <p>Status penerbitan yang jelas</p>
                </li>
                <li>
                    <span class="auth-feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>
                    </span>
                    <p>Jejak perubahan setiap tindakan</p>
                </li>
                <li>
                    <span class="auth-feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.2 19 6v6.1c0 4.1-2.8 7.2-7 8.7-4.2-1.5-7-4.6-7-8.7V6z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <p>Akses sesuai peran pengguna</p>
                </li>
            </ul>
        </div>
    </aside>

    <main class="auth-panel">
        <div class="auth-panel-inner">
            <span class="auth-rule" aria-hidden="true"></span>
            <p class="auth-steper">MASUK KE SISTEM</p>
            <h2 class="auth-title">Selamat datang kembali</h2>
            <p class="auth-subtitle">Gunakan akun redaksi yang telah terdaftar untuk melanjutkan.</p>

            @if($errors->any())
                <div class="auth-alert auth-alert-error" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                    <div>
                        <strong>Masuk gagal</strong>
                        <p>{{ $errors->first() }}</p>
                        @if($remaining > 0 && $remaining < $maxAttempts)
                            <p class="auth-alert-meta">Sisa percobaan: {{ $remaining }} dari {{ $maxAttempts }}.</p>
                        @endif
                    </div>
                </div>
            @endif

            @if($locked)
                <div class="auth-alert auth-alert-wait" x-data="loginTimer({{ $wait }})" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <div>
                        <strong>Akun sementara terkunci</strong>
                        <p>Formulir dapat digunakan kembali dalam <b class="tabular-nums" x-text="label"></b>.</p>
                    </div>
                </div>
            @endif

            <form class="auth-form" method="POST" action="{{ route('login.store') }}" x-ref="form" @submit.prevent="submit()">
                @csrf

                <label class="auth-field">
                    <span>Alamat email</span>
                    <span class="auth-input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7 8.5 5.5L20.5 7"/></svg>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            placeholder="nama@kronika.test"
                            :disabled="{{ $locked ? 'true' : 'false' }}"
                            required
                        >
                    </span>
                </label>

                <label class="auth-field">
                    <span>Kata sandi</span>
                    <span class="auth-input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="10.5" rx="2.5"/><path d="M8 10V7.5a4 4 0 0 1 8 0V10"/></svg>
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            :disabled="{{ $locked ? 'true' : 'false' }}"
                            required
                        >
                        <button
                            class="auth-password-toggle"
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            :aria-pressed="showPassword.toString()"
                        >
                            <svg x-show="!showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="showPassword" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.1 3.6M6.2 6.2A17 17 0 0 0 2 12s3.6 6 10 6a10.6 10.6 0 0 0 3.8-.7"/></svg>
                        </button>
                    </span>
                </label>

                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) :disabled="{{ $locked ? 'true' : 'false' }}">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button class="auth-submit" type="submit" :disabled="submitting || {{ $locked ? 'true' : 'false' }}">
                    <span x-show="!submitting">Masuk ke panel</span>
                    <span x-show="submitting" x-cloak>Memproses...</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </form>

            <div class="auth-foot">
                <p class="auth-foot-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>
                    <span>Maksimal {{ $maxAttempts }} percobaan gagal sebelum jeda {{ (int) config('login.cooldown_minutes', 15) }} menit.</span>
                </p>
                <a href="{{ route('home') }}">Kembali ke beranda &rarr;</a>
            </div>
        </div>
    </main>
</div>
@endsection
