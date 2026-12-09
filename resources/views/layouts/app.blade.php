<!doctype html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <script>document.documentElement.classList.add('js');</script>
        <title>{{ $title ?? config('kronika.name') }}</title>
        @hasSection('meta')
            @yield('meta')
        @else
            <meta name="description" content="{{ $description ?? config('kronika.tagline') }}">
            <link rel="canonical" href="{{ url()->current() }}">
            <meta property="og:site_name" content="{{ config('kronika.name') }}">
            <meta property="og:type" content="website">
            <meta property="og:title" content="{{ $title ?? config('kronika.name') }}">
            <meta property="og:description" content="{{ $description ?? config('kronika.tagline') }}">
            <meta property="og:url" content="{{ url()->current() }}">
            <meta name="twitter:card" content="summary">
            <meta name="twitter:title" content="{{ $title ?? config('kronika.name') }}">
            <meta name="twitter:description" content="{{ $description ?? config('kronika.tagline') }}">
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="public-site min-h-screen overflow-x-hidden bg-surface font-sans text-ink antialiased" x-data="publicLayout()">
        <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:p-3">Lompat ke konten</a>

        <header class="site-header">
            <div class="utility">
                <div class="site-wrap">
                    <span class="date">{{ now()->translatedFormat('l, d F Y') }}</span>
                    @if(config('kronika.features.hijri_date'))<span class="hijri">21 Rabiul Akhir 1446 H</span>@endif
                    <b>&bull; EDISI NASIONAL</b>
                    <form role="search" action="{{ route('search') }}" method="GET">
                        <input name="q" value="{{ request('q') }}" placeholder="{{ __('Cari arsip laporan...') }}" aria-label="{{ __('Cari arsip laporan...') }}" />
                        <button type="submit" aria-label="{{ __('Cari') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m16 16 5 5" /></svg>
                        </button>
                    </form>
                    @if(config('kronika.features.language_switcher'))
                        <span class="language-switcher" aria-label="{{ __('Bahasa') }}">
                            @foreach(config('kronika.locales') as $localeOption)
                                <a
                                    class="{{ app()->getLocale() === $localeOption ? 'active' : '' }}"
                                    href="{{ route('locale.switch', $localeOption) }}"
                                    @if(app()->getLocale() === $localeOption) aria-current="true" @endif
                                >{{ ['id' => 'ID', 'en' => 'EN', 'zh' => '中文'][$localeOption] ?? strtoupper($localeOption) }}</a>
                            @endforeach
                        </span>
                    @endif
                </div>
            </div>

            <div class="masthead site-wrap">
                <a href="{{ route('home') }}">
                    <span class="brand-mark" aria-hidden="true">K</span>
                    <span class="brand-word">KRONIKA</span>
                </a>
                <p>{{ config('kronika.tagline') }}</p>
            </div>

            @if(config('kronika.features.market_ticker'))
            <div class="ticker">
                <div class="site-wrap">
                    <b>PASAR MODAL</b>
                    <span>IHSG: <i>7.798,98 &minus;0,24%</i></span>
                    <span class="ticker-spacer">USD/IDR: 15.620 &nbsp;&middot;&nbsp; LOGAM: 94.812 (+0,12%) &nbsp;&middot;&nbsp; MINYAK WTI: $71,20</span>
                </div>
            </div>
            @endif

            <div class="header-ad">
                <div class="site-wrap header-ad__wrap">
                    <x-ad-slot type="leaderboard" :wide="true" />
                </div>
            </div>

        </header>

        <nav class="main-nav" aria-label="Navigasi utama" data-sticky-nav>
            <div class="site-wrap">
                <a class="nav-brand" href="{{ route('home') }}" aria-label="{{ config('kronika.name') }}">
                    <span class="brand-mark" aria-hidden="true">K</span>
                    <span class="brand-word">{{ config('kronika.name') }}</span>
                </a>

                <button
                    class="nav-toggle"
                    type="button"
                    @click="mobileNavOpen = !mobileNavOpen"
                    :aria-expanded="mobileNavOpen ? 'true' : 'false'"
                    aria-label="{{ __('Buka menu navigasi') }}"
                >
                    <svg x-show="!mobileNavOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg x-show="mobileNavOpen" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>

                <div class="nav-links" :class="{ 'is-open': mobileNavOpen }">
                    <a href="{{ route('home') }}" @if(request()->routeIs('home')) class="active" aria-current="page" @endif>{{ mb_strtoupper(__('Beranda')) }}</a>
                    @if(\Illuminate\Support\Facades\Schema::hasTable('channels'))
                        @foreach(\App\Models\Channel::where('is_active', true)->where('show_in_menu', true)->orderBy('sort_order')->get() as $menuChannel)
                            <a
                                href="{{ route('channel.show', $menuChannel->slug) }}"
                                @if(request()->is('kanal/'.$menuChannel->slug)) class="active" aria-current="page" @endif
                            >{{ mb_strtoupper($labels->channel($menuChannel)) }}</a>
                        @endforeach
                    @endif
                    @if(\Illuminate\Support\Facades\Schema::hasTable('channels'))
                        @php
                            $moreChannels = \App\Models\Channel::where('is_active', true)
                                ->where('show_in_menu', false)
                                ->orderBy('sort_order')->get();
                        @endphp
                        @if($moreChannels->isNotEmpty())
                            <div class="nav-more" @click.outside="moreOpen = false">
                                <button type="button" @click="moreOpen = !moreOpen" :aria-expanded="moreOpen">
                                    {{ __('LAINNYA') }} <span aria-hidden="true">&#8964;</span>
                                </button>
                                <div class="nav-more-menu" x-show="moreOpen" x-cloak>
                                    @foreach($moreChannels as $moreChannel)
                                        <a href="{{ route('channel.show', $moreChannel->slug) }}">{{ $labels->channel($moreChannel) }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                    <div class="nav-mobile-extras">
                        <form role="search" action="{{ route('search') }}" method="GET">
                            <input name="q" value="{{ request('q') }}" placeholder="{{ __('Cari arsip laporan...') }}" aria-label="{{ __('Cari arsip laporan...') }}" />
                            <button type="submit" aria-label="{{ __('Cari') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg>
                            </button>
                        </form>
                        @if(config('kronika.features.language_switcher'))
                            <span class="language-switcher" aria-label="{{ __('Bahasa') }}">
                                @foreach(config('kronika.locales') as $localeOption)
                                    <a class="{{ app()->getLocale() === $localeOption ? 'active' : '' }}" href="{{ route('locale.switch', $localeOption) }}">{{ ['id' => 'ID', 'en' => 'EN', 'zh' => '中文'][$localeOption] ?? strtoupper($localeOption) }}</a>
                                @endforeach
                            </span>
                        @endif
                    </div>
                </div>

                <div class="nav-compact" x-data="{ searchOpen: false, searchQuery: '' }">
                    <form role="search" action="{{ route('search') }}" method="GET" class="nav-search-form" :class="searchOpen ? 'is-open' : ''" @click.away="searchOpen = false">
                        <input name="q" x-ref="searchInput" x-model="searchQuery" placeholder="{{ __('Cari...') }}" :class="searchOpen ? 'is-open' : ''" />
                        <button type="button" @click="searchOpen ? $el.form.submit() : (searchOpen = true, $nextTick(() => $refs.searchInput.focus()))" aria-label="{{ __('Cari') }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg>
                        </button>
                    </form>
                    @if(config('kronika.features.language_switcher'))
                        <span class="language-switcher" aria-label="{{ __('Bahasa') }}">
                            @foreach(config('kronika.locales') as $localeOption)
                                <a
                                    class="{{ app()->getLocale() === $localeOption ? 'active' : '' }}"
                                    href="{{ route('locale.switch', $localeOption) }}"
                                    @if(app()->getLocale() === $localeOption) aria-current="true" @endif
                                >{{ ['id' => 'ID', 'en' => 'EN', 'zh' => '中文'][$localeOption] ?? strtoupper($localeOption) }}</a>
                            @endforeach
                        </span>
                    @endif
                </div>
            </div>
        </nav>

        <main id="konten">@yield('content')</main>

        <div class="footer-ad site-wrap"><x-ad-slot type="banner" /></div>

        <footer class="site-footer">
            <div class="site-wrap footer-grid">
                <div>
                    <h2>KRONIKA</h2>
                    <p>Pemberitaan investigatif independen, menyajikan akurasi data, integritas jurnalisme, dan analisis mendalam bagi publik pembaca nasional.</p>
                    <b>PT KRONIKA MEDIA NUSANTARA</b>
                    <p>Gedung Pers Kebon Sirih Lt. 6, Jakarta Pusat<br />Telepon: Redaksi (021) 345-9051<br />Pos-el: redaksi@kronika.id</p>
                </div>
                <div>
                    <h3>KATEGORI BERITA</h3>
                    <nav aria-label="Kategori berita">
                        <a href="{{ route('home') }}">{{ __('Beranda') }}</a>
                        @if(\Illuminate\Support\Facades\Schema::hasTable('channels'))
                            @foreach(\App\Models\Channel::where('is_active', true)->orderBy('sort_order')->get() as $footerChannel)
                                <a href="{{ route('channel.show', $footerChannel->slug) }}">{{ $labels->channel($footerChannel) }}</a>
                            @endforeach
                        @endif
                    </nav>
                </div>
                <div>
                    <h3>STANDAR &amp; LEMBAGA</h3>
                    <nav aria-label="Standar dan lembaga">
                        <a href="#">Susunan Redaksi</a>
                        <a href="#">Pedoman Pemberitaan Media Siber</a>
                        <a href="#">Standar Etika Jurnalistik</a>
                        <a href="#">Kebijakan Koreksi &amp; Ralat</a>
                        <a href="#">Tentang Kami</a>
                        <a href="#">Kontak Redaksi &amp; Iklan</a>
                    </nav>
                </div>
                <div>
                    <h3>LAYANAN</h3>
                    <nav aria-label="Layanan">
                        <a href="#">Indeks Berita</a>
                        <a href="#">Arsip Investigasi</a>
                        <a href="#">Surat Kabar Digital</a>
                        <a href="#">Sindikasi RSS</a>
                    </nav>
                </div>
            </div>
            <div class="footer-bottom">
                <div class="site-wrap">
                    <span>&copy; 2024 KRONIKA. Terbit setiap hari di Jakarta.</span>
                    <span>Pedoman Siber &nbsp;&middot;&nbsp; Redaksi &nbsp;&middot;&nbsp; Kontak</span>
                </div>
            </div>
        </footer>
    </body>
</html>
