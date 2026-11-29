<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Panel Redaksi' }} &middot; KRONIKA</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
@php
    $adminNotificationQuery = \App\Models\Notification::visibleTo(auth()->user());
    $adminNotifications = (clone $adminNotificationQuery)->latest()->take(6)->get();
    $adminUnread = (clone $adminNotificationQuery)->unread()->count();
@endphp
<body
    class="admin-shell min-h-screen bg-surface font-sans text-ink antialiased"
    x-data="adminLayout(@js([
        'name' => auth()->user()->name,
        'email' => auth()->user()->email,
        'role' => auth()->user()->displayRole(),
        'workspace' => auth()->user()->isExternal() ? auth()->user()->accountWorkspace() : null,
        'avatar_url' => auth()->user()->avatar_url,
        'initials' => auth()->user()->initials,
        'is_active' => (bool) auth()->user()->is_active,
    ]))"
    x-init="init()"
    @keydown.escape.window="closeAll()"
    @keydown.ctrl.enter.window.prevent="submitAccount()"
    @keydown.meta.enter.window.prevent="submitAccount()"
    @admin:close-dropdowns.window="notificationsOpen = false"
>
    <aside class="admin-sidebar fixed inset-y-0 left-0 z-40 flex w-60 flex-col border-r border-line bg-paper px-4 py-6 shadow-sm transition-all duration-200" :class="{ 'is-collapsed': sidebarCollapsed, 'is-open': mobileOpen }">
        <a class="admin-logo mb-8 px-3 font-serif text-3xl font-bold text-ink" href="{{ route('admin.dashboard') }}"><span>KRONIKA</span><small>K</small></a>
        <nav class="grid gap-1">
            <a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 11 12 4l8 7v9H4v-9Z"/><path d="M9 20v-6h6v6"/></svg></span><span class="menu-label">Dashboard</span></a>
            <a class="admin-nav-link {{ request()->routeIs('admin.articles.*') ? 'is-active' : '' }}" href="{{ route('admin.articles.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 3h9l4 4v14H6V3Z"/><path d="M14 3v5h5M9 12h6M9 16h6"/></svg></span><span class="menu-label">Artikel</span></a>
            @if(auth()->user()->canManageBreakingNews())
                <a class="admin-nav-link {{ request()->routeIs('admin.breaking-news.*') ? 'is-active' : '' }}" href="{{ route('admin.breaking-news.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/></svg></span><span class="menu-label">Breaking News</span></a>
            @endif
            @if(auth()->user()->canManageGlobalContent())
                <a class="admin-nav-link {{ request()->routeIs('admin.videos.*', 'admin.video-categories.*') ? 'is-active' : '' }}" href="{{ route('admin.videos.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3V9Z"/></svg></span><span class="menu-label">Video</span></a>
                <a class="admin-nav-link {{ request()->routeIs('admin.ads.*') ? 'is-active' : '' }}" href="{{ route('admin.ads.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="M7 9h10M7 13h6"/></svg></span><span class="menu-label">Iklan</span></a>
                <a class="admin-nav-link {{ request()->routeIs('admin.reports.*') ? 'is-active' : '' }}" href="{{ route('admin.reports.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span><span class="menu-label">Laporan</span></a>
            @endif
            @if(auth()->user()->role->value === 'admin')
                <a class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.2 3.2-5 7-5s6.2 1.8 7 5"/></svg></span><span class="menu-label">Pengguna</span></a>
                <a class="admin-nav-link {{ request()->routeIs('admin.activity.*') ? 'is-active' : '' }}" href="{{ route('admin.activity.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg></span><span class="menu-label">Aktivitas</span></a>
            @endif
        </nav>
        <button class="admin-nav-link mt-auto" type="button" @click="openAccount()" aria-label="Buka pengaturan akun"><span class="menu-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5.5 20c.8-3.5 3.3-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M19 5.5 20.5 7 19 8.5 17.5 7 19 5.5Z"/></svg></span><span class="menu-label">Pengaturan Akun</span></button>
    </aside>

    <div class="admin-drawer-backdrop fixed inset-0 z-30 bg-ink/40 lg:hidden" x-show="mobileOpen" x-cloak @click="mobileOpen = false"></div>

    <main class="admin-main ml-60 min-h-screen transition-all duration-200" :class="{ 'is-expanded': sidebarCollapsed }">
        <header class="admin-topbar sticky top-0 z-30 flex h-16 items-center justify-between border-b border-line bg-paper px-4 shadow-sm sm:px-6">
            <div class="flex items-center gap-4">
                <button class="admin-icon-button" type="button" @click="toggleDrawer" aria-label="Buka atau susutkan sidebar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <span class="hidden text-sm font-semibold text-ink-soft sm:inline">Panel Redaksi</span>
            </div>
            <div class="admin-user flex items-center gap-2 sm:gap-4">
                <div class="relative">
                    <button class="admin-icon-button" type="button" @click="notificationsOpen = !notificationsOpen" :class="{ 'has-new': {{ $adminUnread > 0 ? 'true' : 'false' }} }" aria-label="Notifikasi" :aria-expanded="notificationsOpen">
                        <svg class="bell-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                        @if($adminUnread > 0)<b class="notif-badge">{{ $adminUnread }}</b>@endif
                    </button>
                    <div class="admin-notifications" x-show="notificationsOpen" x-cloak x-transition @click.stop>
                        <div class="flex items-center justify-between border-b border-line pb-2">
                            <strong>Notifikasi @if($adminUnread > 0)<span class="notification-unread-count">{{ $adminUnread }} baru</span>@endif</strong>
                            @if($adminUnread > 0)
                                <form method="POST" action="{{ route('admin.notifications.readAll') }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold text-accent hover:underline">Tandai semua</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 overflow-y-auto">
                            @forelse($adminNotifications as $notification)
                                @php
                                    $notificationLink = auth()->user()->isInternal() && ! empty($notification->data['url'])
                                        ? $notification->data['url']
                                        : route('admin.notifications.index').'#notifikasi-'.$notification->id;
                                @endphp
                                <div class="notification-item {{ $notification->read_at === null ? 'is-unread' : '' }}" id="notifikasi-{{ $notification->id }}">
                                    <a href="{{ $notificationLink }}" @click="notificationsOpen = false">
                                        <span class="notification-meta">
                                            <b>{{ $notification->data['area'] ?? 'Panel Redaksi' }}</b>
                                            <time>{{ $notification->created_at->diffForHumans() }}</time>
                                        </span>
                                        <strong>{{ $notification->title }}</strong>
                                        <small>{{ $notification->message }}</small>
                                        @if(! empty($notification->data['actor']))
                                            <small class="notification-actor">Oleh {{ $notification->data['actor'] }}@if(! empty($notification->data['actor_role'])) &middot; {{ $notification->data['actor_role'] }}@endif</small>
                                        @endif
                                    </a>
                                    @if($notification->read_at === null)
                                        <form method="POST" action="{{ route('admin.notifications.read', $notification) }}">
                                            @csrf
                                            <button type="submit" title="Tandai sudah dibaca" aria-label="Tandai sudah dibaca">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <p class="py-4 text-sm text-ink-soft">Belum ada notifikasi.</p>
                            @endforelse
                        </div>
                        <a class="notification-all" href="{{ route('admin.notifications.index') }}" @click="notificationsOpen = false">Lihat semua notifikasi &rarr;</a>
                    </div>
                </div>
                <span class="hidden text-sm text-ink-soft md:inline">
                    {{ auth()->user()->name }} &middot; {{ auth()->user()->displayRole() }}
                    @if(auth()->user()->isExternal())
                        <b class="ml-1 font-semibold text-accent">/ {{ auth()->user()->accountWorkspace() }}</b>
                    @endif
                </span>
                <button class="admin-btn admin-btn-dark" type="button" @click="logoutOpen = true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 5H5v14h5"/><path d="m14 8 4 4-4 4M8 12h10"/></svg>
                    <span class="hidden sm:inline">KELUAR</span>
                </button>
            </div>
        </header>

        @if(session('toast'))
            <x-admin.toast
                :type="session('toast.type', 'created')"
                :area="session('toast.area', 'Panel Redaksi')"
                :title="session('toast.title', 'Berhasil')"
                :message="session('toast.message', '')"
                :details="session('toast.details', [])"
                :undo-action="session('toast.undo_action')"
                :undo-label="session('toast.undo_label', 'Pulihkan data ini')"
            />
        @endif
        @if(session('error'))
            <x-admin.toast type="error" area="Sistem" title="Tindakan gagal" :message="session('error')" />
        @endif

        @yield('content')
    </main>

    <div class="modal-overlay" x-show="logoutOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="logout-title">
        <div class="modal-backdrop" @click="logoutOpen=false"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="logoutOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="logoutOpen=false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 5H5v14h5"/><path d="m14 8 4 4-4 4M8 12h10"/></svg>
            </div>
            <h2 id="logout-title" class="mt-4 font-serif text-2xl font-bold text-ink">Keluar dari panel?</h2>
            <p class="mt-2 text-sm text-ink-soft">Sesi panel redaksi akan diakhiri. Anda harus login kembali untuk masuk.</p>
            <form class="mt-6 flex justify-center gap-3" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="admin-btn admin-btn-ghost" type="button" @click="logoutOpen=false">Batal</button>
                <button class="admin-btn admin-btn-danger" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 5H5v14h5"/><path d="m14 8 4 4-4 4M8 12h10"/></svg>
                    Ya, Keluar
                </button>
            </form>
        </div>
    </div>

    {{-- Modal pengaturan akun --}}
    <div class="modal-overlay" x-show="accountOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="account-modal-title">
        <div class="modal-backdrop" @click="closeAccount()"></div>
        <div class="modal-panel modal-panel-lg max-w-2xl" x-show="accountOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker">AKUN REDAKSI</p>
                    <h2 id="account-modal-title" class="modal-title">Pengaturan Akun</h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="closeAccount()">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <form class="modal-scroll" method="POST" enctype="multipart/form-data" action="{{ route('admin.account.update') }}" x-ref="accountForm">
                @csrf
                @method('PUT')

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">01</b>
                        <div>
                            <p class="section-title">INFORMASI AKUN</p>
                            <p class="section-hint">Data akun dan status akses yang sedang digunakan.</p>
                        </div>
                    </div>
                    <div class="account-overview">
                        <div class="account-profile">
                            <span class="avatar avatar-lg">
                                <template x-if="accountAvatar"><img :src="accountAvatar" alt="Foto profil akun"></template>
                                <span x-show="!accountAvatar" x-text="account.initials"></span>
                            </span>
                            <div class="account-profile-copy">
                                <strong class="font-serif text-xl text-ink" x-text="account.name"></strong>
                                <span class="text-xs text-ink-soft" x-text="account.email"></span>
                            </div>
                        </div>
                        <div class="account-status-card" :class="account.is_active ? 'is-on' : 'is-off'">
                            <div class="account-status-top">
                                <span>STATUS AKUN</span>
                                <span class="account-status-dot"></span>
                            </div>
                            <strong x-text="account.is_active ? 'Akun Aktif' : 'Akun Nonaktif'"></strong>
                            <p x-text="account.is_active ? 'Anda dapat mengakses seluruh menu redaksi.' : 'Akses panel redaksi sedang dibekukan.'"></p>
                            <span class="account-status-track"><span class="account-status-knob"></span></span>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">02</b>
                        <div>
                            <p class="section-title">UBAH PROFIL</p>
                            <p class="section-hint">Nama, email, dan foto profil yang digunakan pada akun ini.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-grid cols-2">
                            <label class="field">
                                <span>Nama lengkap <i class="req">*</i></span>
                                <input class="input" name="name" x-ref="accountName" x-model="accountForm.name" required>
                            </label>
                            <label class="field">
                                <span>Alamat email <i class="req">*</i></span>
                                <input class="input" type="email" name="email" x-model="accountForm.email" required>
                            </label>
                        </div>
                        <div
                            class="profile-upload-card"
                            :class="accountAvatarActive && 'is-dragging'"
                            @dragover.prevent="accountAvatarActive = true"
                            @dragenter.prevent="accountAvatarActive = true"
                            @dragleave.prevent="accountAvatarActive = false"
                            @drop.prevent="accountAvatarActive = false; accountAvatarDropped($event)"
                            @click="if (!$event.target.closest('button, label')) $refs.accountAvatarInput.click()"
                        >
                            <span class="profile-upload-avatar">
                                <span class="avatar avatar-lg">
                                    <template x-if="accountAvatar"><img :src="accountAvatar" alt="Pratinjau foto profil"></template>
                                    <span x-show="!accountAvatar" x-text="account.initials"></span>
                                </span>
                                <span class="profile-upload-camera" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 8h3l1.5-2h7L17 8h3v11H4V8Z"/><circle cx="12" cy="13" r="3.2"/></svg>
                                </span>
                            </span>
                            <div class="profile-upload-copy">
                                <strong>Foto profil</strong>
                                <span x-text="accountAvatarName || 'Tarik foto ke sini atau pilih dari perangkat'"></span>
                                <small>JPG, PNG, WebP &middot; maksimal 4 MB</small>
                            </div>
                            <div class="profile-upload-actions">
                                <label class="admin-btn admin-btn-sm admin-btn-ghost" for="account-avatar">Pilih foto</label>
                                <input class="sr-only" id="account-avatar" x-ref="accountAvatarInput" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" @change="accountAvatarSelected($event)">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">03</b>
                        <div>
                            <p class="section-title">KATA SANDI</p>
                            <p class="section-hint">Kosongkan kedua kolom jika kata sandi tidak diubah.</p>
                        </div>
                    </div>
                    <div class="form-grid cols-2">
                        <label class="field">
                            <span>Kata sandi baru</span>
                            <input class="input" type="password" name="password" x-model="accountForm.password" autocomplete="new-password">
                        </label>
                        <label class="field">
                            <span>Ulangi kata sandi</span>
                            <input class="input" type="password" name="password_confirmation" x-model="accountForm.password_confirmation" autocomplete="new-password">
                        </label>
                    </div>
                </section>

                <div class="modal-foot">
                    <span class="shortcut-hint">Simpan cepat <kbd>Ctrl</kbd> + <kbd>Enter</kbd></span>
                    <div class="flex gap-3">
                        <button class="admin-btn admin-btn-ghost" type="button" @click="closeAccount()">Batal</button>
                        <button class="admin-btn admin-btn-dark" type="submit">Simpan Pengaturan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
