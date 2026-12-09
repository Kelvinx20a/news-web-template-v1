<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>{{ $title ?? config('kronika.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen overflow-x-hidden bg-surface font-sans text-ink antialiased" x-data="{ loginOpen: {{ $errors->any() ? 'true' : 'false' }} }">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:absolute focus:p-3"
            >Lompat ke konten</a
        >
        <header class="site-header bg-paper">
            <x-ad-slot type="leaderboard" />
            <div class="utility border-y border-line text-xs text-ink-soft">
                 <div class="mx-auto flex max-w-[77.5rem] flex-wrap items-center gap-4 px-4 py-2">
                    <span>Kamis, 24 Oktober 2024</span
                    ><span>21 Rabiul Akhir 1446 H</span><b>• EDISI NASIONAL</b>
                    <form>
                        <input
                            placeholder="Cari arsip laporan..."
                            aria-label="Cari arsip laporan"
                        /><button type="submit" aria-label="Cari">⌕</button>
                    </form>
                    <span class="language-switcher"
                        ><button class="border-b-2 border-accent py-4 text-xs font-bold tracking-wider text-accent" type="button">ID</button
                        ><button type="button">EN</button
                        ><button type="button">中文</button></span
                    >@auth<a class="inline-flex items-center gap-2 text-xs font-bold text-ink-soft hover:text-accent" href="#akun"
                        ><svg aria-hidden="true" viewBox="0 0 24 24">
                            <path
                                d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 8a7 7 0 0 0-14 0h14Z"
                            />
                        </svg>
                        {{ auth()->user()->name }}</a>@else<button class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-bold text-ink-soft hover:bg-paper-alt hover:text-accent" type="button" @click="loginOpen = true"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7 8a7 7 0 0 0-14 0h14Z" /></svg><span>MASUK</span></button>@endauth
                </div>
            </div>
            <div class="masthead mx-auto flex max-w-[77.5rem] flex-col items-center gap-2 px-4 py-8 text-center sm:flex-row sm:justify-between sm:text-left">
                 <a class="font-serif text-5xl font-bold tracking-tight" href="/">KRONIKA</a>
                 <p class="text-sm text-ink-soft">{{ config('kronika.tagline') }}</p>
            </div>
            <div class="ticker border-y border-line bg-paper-alt text-xs">
                 <div class="mx-auto flex max-w-[77.5rem] flex-wrap items-center gap-4 px-4 py-2">
                    <b>PASAR MODAL</b><span>IHSG: <i>7.798,98 -0,24%</i></span
                    ><span class="hidden text-ink-soft md:inline"
                        >USD/IDR: 15.620 &nbsp; · &nbsp; LOGAM: 94.812 (+0,12%)
                        &nbsp; · &nbsp; MINYAK WTI: $71,20</span
                    >
                </div>
            </div>
            <nav class="main-nav border-b border-line bg-paper">
                 <div class="mx-auto flex max-w-[77.5rem] flex-wrap items-center gap-6 px-4">
                     <a class="border-b-2 border-accent py-4 text-xs font-bold tracking-wider text-accent" href="{{ route('home') }}">BERANDA</a>
                    @if(\Illuminate\Support\Facades\Schema::hasTable('channels'))
                        @foreach(\App\Models\Channel::where('is_active', true)->where('show_in_menu', true)->orderBy('sort_order')->get() as $menuChannel)
                             <a class="py-4 text-xs font-bold tracking-wider text-ink-soft hover:text-accent {{ request()->is('kanal/'.$menuChannel->slug) ? 'border-b-2 border-accent text-accent' : '' }}" href="{{ route('channel.show', $menuChannel->slug) }}">{{ mb_strtoupper($menuChannel->name) }}</a>
                        @endforeach
                    @endif
                    <a class="py-4 text-xs font-bold tracking-wider text-ink-soft hover:text-accent" href="#">LAINNYA <span aria-hidden="true">⌄</span></a>
                </div>
            </nav>
        </header>
        <main id="konten">@yield('content')</main>
        @guest
            <div x-show="loginOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4" x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="login-title" @keydown.escape.window="loginOpen = false">
                <div class="absolute inset-0 bg-ink/55 backdrop-blur-sm" @click="loginOpen = false"></div>
                <div class="relative w-full max-w-md rounded-2xl border border-line bg-paper p-8 shadow-2xl" x-show="loginOpen" x-transition @click.stop>
                    <button class="absolute right-5 top-5 grid h-9 w-9 place-items-center rounded-full text-ink-soft hover:bg-accent-soft hover:text-accent" type="button" aria-label="Tutup" @click="loginOpen = false"><svg class="modal-close-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                    <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">AKUN KRONIKA</p><h2 id="login-title">Masuk</h2><p class="mt-2 text-sm text-ink-soft">Masuk untuk menyimpan artikel dan menikmati pengalaman KRONIKA.</p>
                    @if($errors->any())<div class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
                    <form class="mt-6 grid gap-3" method="POST" action="{{ route('login.store') }}"><input type="hidden" name="_token" value="{{ csrf_token() }}"><label class="text-sm font-semibold" for="modal-email">Email</label><input class="rounded-lg border border-line bg-paper-alt px-3 py-3 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent-soft" id="modal-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required><label class="text-sm font-semibold" for="modal-password">Kata sandi</label><input class="rounded-lg border border-line bg-paper-alt px-3 py-3 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent-soft" id="modal-password" name="password" type="password" autocomplete="current-password" required><label class="mt-2 flex items-center gap-2 text-sm text-ink-soft"><input type="checkbox" name="remember" @checked(old('remember'))> Ingat saya</label><button class="mt-2 rounded-lg bg-ink px-4 py-3 text-sm font-bold text-paper transition hover:bg-accent" type="submit">MASUK</button></form>
                    <a class="mt-4 block text-center text-sm font-semibold text-accent hover:underline" href="#">Lupa kata sandi?</a>
                </div>
            </div>
        @endguest
        <footer class="mt-16 border-t border-line bg-ink text-paper">
            <div class="site-wrap footer-grid mx-auto grid max-w-[77.5rem] gap-8 px-4 py-12 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <h2>KRONIKA</h2>
                    <p>
                        Pemberitaan investigatif independen, menyajikan akurasi
                        data, integritas jurnalisme, dan analisis mendalam bagi
                        publik pembaca nasional.
                    </p>
                    <b>PT KRONIKA MEDIA NUSANTARA</b>
                    <p>
                        Gedung Pers Kebon Sirih Lt. 6, Jakarta Pusat<br />Telepon:
                        Redaksi (021) 345-9051<br />Pos-el: redaksi@kronika.id
                    </p>
                </div>
                <div>
                    <h3>KATEGORI BERITA</h3>
                    <p>
                        Beranda<br />Ekonomi & Bisnis<br />Politik & Hukum<br />Nasional<br />Internasional<br />Teknologi
                        & Sains<br />Olahraga<br />Kolom & Opini Publik
                    </p>
                </div>
                <div>
                    <h3>STANDAR & LEMBAGA</h3>
                    <p>
                        Susunan Redaksi<br />Pedoman Pemberitaan Media Siber<br />Standar
                        Etika Jurnalistik<br />Kebijakan Koreksi & Ralat<br />Tentang
                        Kami<br />Kontak Redaksi & Iklan
                    </p>
                </div>
                <div>
                    <h3>LAYANAN</h3>
                    <p>
                        Indeks Berita<br />Arsip Investigasi<br />Surat Kabar
                        Digital<br />Sindikasi RSS
                    </p>
                </div>
            </div>
            <div class="border-t border-white/20 py-5 text-xs text-white/70">
                <div class="mx-auto max-w-[77.5rem] px-4">
                    © 2024 KRONIKA. Terbit setiap hari di Jakarta.
                    <span
                        >Pedoman Siber &nbsp; · &nbsp; Redaksi &nbsp; · &nbsp;
                        Kontak</span
                    >
                </div>
            </div>
        </footer>
    </body>
</html>
