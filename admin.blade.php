<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Panel Redaksi' }} · KRONIKA</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-ink antialiased" x-data="adminLayout()" x-init="init()" @keydown.escape.window="closeAll()">
    @php
        $adminNotifications = \App\Models\Notification::where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', auth()->id()))->latest()->take(6)->get();
        $adminUnread = $adminNotifications->whereNull('read_at')->count();
    @endphp
    <aside class="admin-sidebar fixed inset-y-0 left-0 z-40 flex w-60 flex-col border-r border-line bg-paper px-4 py-6 shadow-sm transition-all duration-200" :class="{ 'is-collapsed': sidebarCollapsed, 'is-open': mobileOpen }">
        <a class="mb-8 px-3 font-serif text-3xl font-bold text-ink" href="{{ route('admin.dashboard') }}"><span>KRONIKA</span><small>K</small></a>
        <nav class="grid gap-1">
            <a class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-ink-soft transition hover:bg-accent-soft hover:text-accent {{ request()->routeIs('admin.dashboard') ? 'bg-accent-soft text-accent' : '' }}" href="{{ route('admin.dashboard') }}"><span class="menu-icon">⌂</span><span class="menu-label">Dashboard</span></a>
            <a class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-ink-soft transition hover:bg-accent-soft hover:text-accent {{ request()->routeIs('admin.articles.*') ? 'bg-accent-soft text-accent' : '' }}" href="{{ route('admin.articles.index') }}"><span class="menu-icon">▤</span><span class="menu-label">Artikel</span></a>
            @if(auth()->user()->role->value === 'admin')<a class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-ink-soft transition hover:bg-accent-soft hover:text-accent {{ request()->routeIs('admin.users.*') ? 'bg-accent-soft text-accent' : '' }}" href="{{ route('admin.users.index') }}"><span class="menu-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.2 3.2-5 7-5s6.2 1.8 7 5"/></svg></span><span class="menu-label">Pengguna</span></a>@endif
            <a href="#"><span class="menu-icon">▧</span><span class="menu-label">Media</span></a>
            <a href="#"><span class="menu-icon">#</span><span class="menu-label">Tag</span></a>
            <a href="#"><span class="menu-icon">♙</span><span class="menu-label">Penulis</span></a>
            <a href="#"><span class="menu-icon">▦</span><span class="menu-label">Kategori</span></a>
        </nav>
        <a class="mt-auto flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-ink-soft hover:bg-accent-soft hover:text-accent" href="{{ route('home') }}"><span class="menu-icon">↗</span><span class="menu-label">Lihat Situs</span></a>
    </aside>
    <div class="fixed inset-0 z-30 bg-ink/40 lg:hidden" x-show="mobileOpen" x-cloak @click="mobileOpen = false"></div>
    <main class="admin-main ml-60 min-h-screen transition-all duration-200" :class="{ 'is-expanded': sidebarCollapsed }">
        <header class="admin-topbar sticky top-0 z-30 flex h-16 items-center justify-between border-b border-line bg-paper px-6 shadow-sm">
            <div class="flex items-center gap-4"><button class="rounded-lg p-2 text-ink-soft hover:bg-paper-alt hover:text-accent" type="button" @click="toggleSidebar" aria-label="Susutkan sidebar">☰</button><span>Panel Redaksi</span></div>
            <div class="admin-user flex items-center gap-4">
                <button class="relative rounded-lg p-2 text-ink-soft hover:bg-paper-alt hover:text-accent" type="button" @click="notificationsOpen = !notificationsOpen" :class="{ 'has-new': {{ $adminUnread > 0 ? 'true' : 'false' }} }" aria-label="Notifikasi">
                    <svg class="bell-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></svg>
                    @if($adminUnread > 0)<b>{{ $adminUnread }}</b>@endif
                </button>
                <div class="absolute right-24 top-14 z-50 w-80 rounded-xl border border-line bg-paper p-4 shadow-xl" x-show="notificationsOpen" x-cloak x-transition @click.stop>
                    <strong>Notifikasi</strong>
                    @forelse($adminNotifications as $notification)
                        <form method="POST" action="{{ route('admin.notifications.read', $notification) }}" class="border-b border-line py-3 last:border-0">
                            @csrf
                            <button type="submit"><b>{{ $notification->title }}</b><small>{{ $notification->message }} · {{ $notification->created_at->diffForHumans() }}</small></button>
                        </form>
                    @empty
                        <p>Belum ada notifikasi.</p>
                    @endforelse
                    @if($adminUnread > 0)
                        <form method="POST" action="{{ route('admin.notifications.readAll') }}">
                            @csrf
                            <button type="submit" class="mt-3 text-xs font-bold text-accent hover:underline">Tandai semua dibaca</button>
                        </form>
                    @endif
                </div>
                <span class="hidden text-sm text-ink-soft md:inline">{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role->value) }}</span>
                <button class="inline-flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-xs font-bold text-ink-soft hover:border-accent hover:text-accent" type="button" @click="logoutOpen = true"><svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 5H5v14h5"/><path d="m14 8 4 4-4 4M8 12h10"/></svg> KELUAR</button>
            </div>
        </header>
        @if(session('success'))<div class="fixed right-5 top-20 z-50 flex max-w-sm items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 shadow-xl" x-data="{show:true}" x-init="setTimeout(() => show = false, 10000)" x-show="show" x-transition:enter="toast-enter" x-transition:leave="toast-leave"><span class="grid h-7 w-7 place-items-center rounded-full bg-emerald-600 font-bold text-white">✓</span><span class="grid gap-1 text-sm"><strong>Berhasil</strong><small>{{ session('success') }}</small></span>@if(session('undo_article_id'))<form method="POST" action="{{ route('admin.articles.restore', session('undo_article_id')) }}">@csrf<button class="text-sm font-bold underline" type="submit">Urungkan</button></form>@endif<button class="ml-auto text-xl text-emerald-700 hover:text-emerald-900" @click="show=false" aria-label="Tutup">×</button></div>@endif
        @if(session('error'))<div class="fixed right-5 top-20 z-50 flex items-center gap-3 rounded-xl bg-red-50 p-4 text-sm text-red-800 shadow-xl" x-data="{show:true}" x-show="show" x-transition><span>! {{ session('error') }}</span><button @click="show=false" aria-label="Tutup">×</button></div>@endif
        @yield('content')
    </main>
    <div class="fixed inset-0 z-50 grid place-items-center p-4" x-show="logoutOpen" x-cloak @keydown.escape.window="logoutOpen=false" role="dialog" aria-modal="true"><div class="absolute inset-0 bg-ink/60 backdrop-blur-sm" @click="logoutOpen=false"></div><div class="relative w-full max-w-md rounded-2xl border border-line bg-paper p-6 text-center shadow-2xl" x-show="logoutOpen" x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end"><button class="absolute right-5 top-5 grid h-9 w-9 place-items-center rounded-full text-ink-soft hover:bg-accent-soft hover:text-accent" type="button" aria-label="Tutup" @click="logoutOpen=false"><svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button><div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-amber-100 text-amber-700"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.5 20h19L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg></div><h2>Keluar dari panel?</h2><p>Sesi panel redaksi akan diakhiri. Anda harus login kembali untuk masuk.</p><form method="POST" action="{{ route('logout') }}">@csrf<div class="mt-6 flex justify-center gap-3"><button class="rounded-lg border border-line px-4 py-2.5 text-sm font-semibold text-ink-soft hover:bg-paper-alt" type="button" @click="logoutOpen=false">Batal</button><button class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-800" type="submit"><svg class="h-5 w-5" viewBox="0 0 24 24"><path d="M10 5H5v14h5"/><path d="m14 8 4 4-4 4M8 12h10"/></svg> Ya, Keluar</button></div></form></div></div>
</body>
</html>
