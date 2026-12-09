@extends('layouts.admin')

@section('content')
<div
    class="mx-auto max-w-7xl space-y-6 p-6 lg:p-8"
    x-data="{
        ...userManager({
            storeAction: @js(route('admin.users.store')),
            baseAction: @js(url('/admin/pengguna')),
            roles: @js($roles),
            accountTypes: @js($accountTypes)
        }),
        authorForm: { name: '', job_title: '', bio: '' }
    }"
    @keydown.escape.window="handleEscape()"
    @keydown.ctrl.enter.window.prevent="submitForm()"
    @keydown.meta.enter.window.prevent="submitForm()"
    @admin:close-dropdowns.window="closeDropdowns()"
>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-accent">MANAJEMEN AKUN</p>
            <h1 class="mt-2 font-serif text-4xl font-bold text-ink">Pengguna</h1>
        </div>
        <button class="admin-btn admin-btn-dark" type="button" @click="authorForm = { name: '', job_title: '', bio: '' }; openCreate()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.2 3.2-5 7-5s6.2 1.8 7 5"/></svg>
            User Baru
        </button>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}">
        <x-admin.search value="{{ request('q') }}" placeholder="Cari nama atau email..." label="Cari nama atau email" />
    </form>

    <x-admin.bulk
        :action="route('admin.users.bulkDestroy')"
        :clear-action="null"
        :ids="$users->getCollection()->pluck('id')"
        label="pengguna"
        :total="$users->total()"
    >
    <section class="overflow-hidden rounded-xl border border-line bg-paper shadow-sm">
        <div class="overflow-x-auto">
            <div class="min-w-[820px]">
                <div class="grid grid-cols-[minmax(15rem,1.6fr)_minmax(15rem,1.8fr)_7rem_7rem_10rem] items-center gap-4 border-b border-line bg-paper-alt px-4 py-3 text-xs font-bold uppercase tracking-wide text-ink-soft">
                    <span>Nama</span><span>Email</span><span>Role</span><span>Status</span><span>Aksi</span>
                </div>
                @forelse($users as $user)
                    @php
                        $penName = $user->author?->name;
                        $jobTitle = $user->author?->job_title;
                        $hasPenName = $penName && $penName !== $user->name;
                        $userPayload = [
                            'id' => $user->id,
                            'name' => $user->name,
                            'email' => $user->email,
                            'role' => $user->role->value,
                            'account_type' => $user->account_type ?: 'internal',
                            'organization_name' => $user->organization_name,
                            'is_active' => $user->is_active,
                            'avatar_url' => $user->avatar_url,
                            'initials' => $user->initials,
                        ];
                        $authorPayload = [
                            'name' => $hasPenName ? $penName : '',
                            'job_title' => (string) ($jobTitle ?? ''),
                            'bio' => (string) ($user->author?->bio ?? ''),
                        ];
                    @endphp
                    <div
                        class="admin-row grid grid-cols-[minmax(15rem,1.6fr)_minmax(15rem,1.8fr)_7rem_7rem_10rem] items-center gap-4 border-b border-line px-4 py-3 text-sm last:border-b-0"
                        tabindex="0"
                        role="button"
                        aria-label="Ubah pengguna {{ $user->name }}"
                        @click="if (!$event.target.closest('a, button, form, input')) { authorForm = @js($authorPayload); openEdit(@js($userPayload)); }"
                        @keydown.enter.prevent="authorForm = @js($authorPayload); openEdit(@js($userPayload))"
                    >
                        <span class="flex items-center gap-3">
                            <input class="bulk-checkbox" type="checkbox" :checked="isSelected({{ $user->id }})" @change="toggleSelected({{ $user->id }})" aria-label="Pilih {{ $user->name }}">
                            <span class="avatar">
                                @if($user->avatar_url)
                                    <img src="{{ $user->avatar_url }}" alt="Foto {{ $user->name }}">
                                @else
                                    {{ $user->initials }}
                                @endif
                            </span>
                            <span class="flex flex-col">
                                <strong class="row-title font-semibold text-ink">{{ $hasPenName ? $penName : $user->name }}</strong>
                                @if($hasPenName)
                                    <small class="text-[11px] text-ink-soft">Nama akun: {{ $user->name }}@if($jobTitle) &middot; {{ $jobTitle }}@endif</small>
                                @endif
                                @if($user->isExternal())
                                    <small class="text-[11px] font-semibold uppercase tracking-wide text-accent">Eksternal &middot; {{ $user->organization_name ?: 'Tanpa organisasi' }}</small>
                                @endif
                            </span>
                        </span>
                        <span class="truncate text-ink-soft">{{ $user->email }}</span>
                        <span class="admin-badge w-fit">{{ $user->displayRole() }}</span>
                        <span class="status-pill user-status-pill {{ $user->is_active ? 'is-on' : 'is-off' }}"><i></i>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        <span class="flex gap-2">
                            <button class="admin-btn admin-btn-sm admin-btn-soft-blue" type="button" @click="authorForm = @js($authorPayload); openEdit(@js($userPayload))">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>
                                Ubah
                            </button>
                            @if($user->id !== auth()->id())
                                <button class="admin-btn admin-btn-sm admin-btn-soft-red" type="button" @click="deleteOpen = true; deleteAction = @js(route('admin.users.destroy', $user)); deleteTitle = @js($user->name)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                                    Hapus
                                </button>
                            @endif
                        </span>
                    </div>
                @empty
                    <p class="admin-empty">Belum ada user.</p>
                @endforelse
            </div>
        </div>
        <div class="border-t border-line p-4">{{ $users->links() }}</div>
    </section>
    </x-admin.bulk>

    {{-- Modal pengguna --}}
    <div class="modal-overlay" x-show="formOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="user-modal-title">
        <div class="modal-backdrop" @click="closeForm()"></div>
        <div class="modal-panel modal-panel-lg max-w-2xl" x-show="formOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <div class="modal-head">
                <div>
                    <p class="modal-kicker" x-text="editing ? 'EDIT USER' : 'USER BARU'"></p>
                    <h2 id="user-modal-title" class="modal-title" x-text="editing ? 'Ubah Pengguna' : 'Tambah Pengguna'"></h2>
                </div>
                <button class="modal-close" type="button" aria-label="Tutup" @click="closeForm()">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <form class="modal-scroll" method="POST" enctype="multipart/form-data" :action="formAction" x-ref="userForm">
                @csrf
                <input type="hidden" name="_method" x-bind:value="editing ? 'PUT' : 'POST'">

                <div class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">01</b>
                        <div>
                            <p class="section-title">FOTO PROFIL</p>
                            <p class="section-hint">Foto ini tampil di tabel pengguna dan pilihan penulis artikel.</p>
                        </div>
                    </div>
                    <div
                        class="profile-upload-card"
                        :class="avatarActive && 'is-dragging'"
                        @dragover.prevent="avatarActive = true"
                        @dragenter.prevent="avatarActive = true"
                        @dragleave.prevent="avatarActive = false"
                        @drop.prevent="avatarActive = false; avatarDropped($event)"
                        @click="if (!$event.target.closest('button, label')) $refs.avatarInput.click()"
                    >
                        <span class="profile-upload-avatar">
                            <span class="avatar avatar-lg">
                                <template x-if="avatarPreview"><img :src="avatarPreview" alt="Pratinjau foto profil"></template>
                                <span x-show="!avatarPreview" x-text="form.name ? form.name.slice(0, 2).toUpperCase() : '?'"></span>
                            </span>
                            <span class="profile-upload-camera" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 8h3l1.5-2h7L17 8h3v11H4V8Z"/><circle cx="12" cy="13" r="3.2"/></svg>
                            </span>
                        </span>
                        <div class="profile-upload-copy">
                            <strong>Foto profil</strong>
                            <span x-text="avatarName || 'Tarik foto ke sini atau pilih dari perangkat'"></span>
                            <small>JPG, PNG, WebP &middot; maksimal 4 MB</small>
                        </div>
                        <div class="profile-upload-actions">
                            <label class="admin-btn admin-btn-sm admin-btn-ghost" for="user-avatar">Pilih foto</label>
                            <input class="sr-only" id="user-avatar" x-ref="avatarInput" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" @change="avatarSelected($event)">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">02</b>
                        <div>
                            <p class="section-title">DATA AKUN</p>
                            <p class="section-hint">Nama, email, dan kata sandi pengguna.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-grid cols-2">
                            <label class="field">
                                <span>Nama <i class="req">*</i></span>
                                <input class="input" name="name" x-ref="userName" x-model="form.name" required>
                            </label>
                            <label class="field">
                                <span>Email <i class="req">*</i></span>
                                <input class="input" name="email" type="email" x-model="form.email" required>
                            </label>
                        </div>
                        <label class="field">
                            <span x-text="editing ? 'Password baru' : 'Password'"></span> <i class="req" x-show="!editing">*</i>
                            <input class="input" name="password" x-ref="userPassword" type="password" :required="!editing" autocomplete="new-password" :placeholder="editing ? 'Kosongkan jika tidak mengganti password' : 'Minimal 8 karakter'">
                            <small class="text-xs font-normal text-ink-soft" x-text="editing ? 'Mengisi kolom ini akan menetapkan password baru dan menggantikan password lama pengguna.' : 'Password ini dipakai pengguna untuk masuk pertama kali.'"></small>
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">03</b>
                        <div>
                            <p class="section-title">IDENTITAS PENULIS</p>
                            <p class="section-hint">Nama pena, jabatan, dan bio yang tampil bersama artikel.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <label class="field">
                            <span>Nama penulis</span>
                            <input class="input" name="author_name" x-model="authorForm.name" maxlength="120" placeholder="Kosongkan untuk memakai nama akun">
                        </label>
                        <label class="field">
                            <span>Jabatan penulis</span>
                            <input class="input" name="author_job_title" x-model="authorForm.job_title" maxlength="120" placeholder="Contoh: Redaktur">
                        </label>
                        <label class="field">
                            <span>Bio singkat</span>
                            <textarea class="input" name="author_bio" x-model="authorForm.bio" maxlength="2000" rows="3" placeholder="Deskripsi singkat penulis"></textarea>
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-heading">
                        <b class="section-badge">04</b>
                        <div>
                            <p class="section-title">HAK AKSES</p>
                            <p class="section-hint">Peran menentukan menu dan aksi yang tersedia.</p>
                        </div>
                    </div>
                    <div class="form-grid cols-2">
                        <div class="field dropdown" @click.outside="accountTypeOpen = false">
                            <span>Tipe akun <i class="req">*</i></span>
                            <input type="hidden" name="account_type" x-model="form.account_type" required>
                            <button class="select-trigger" type="button" @click="accountTypeOpen = !accountTypeOpen; roleOpen = false" :aria-expanded="accountTypeOpen">
                                <span :class="!currentAccountType() && 'placeholder'" x-text="currentAccountType()?.label || 'Pilih tipe akun'"></span>
                                <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="dropdown-menu" x-show="accountTypeOpen" x-cloak>
                                <template x-for="type in accountTypes" :key="type.value">
                                    <button class="dropdown-option" type="button" :class="form.account_type === type.value && 'is-selected'" @click="chooseAccountType(type.value)">
                                        <span class="flex-1" x-text="type.label"></span>
                                        <svg x-show="form.account_type === type.value" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                    </button>
                                </template>
                            </div>
                            <span class="text-xs font-normal text-ink-soft" x-show="form.account_type === 'external'">Akun eksternal hanya melihat ruang artikelnya sendiri.</span>
                        </div>
                        <div class="field" x-show="form.account_type === 'external'" x-cloak>
                            <span>Nama organisasi / pihak <i class="req">*</i></span>
                            <input class="input" name="organization_name" x-model="form.organization_name" maxlength="120" :required="form.account_type === 'external'" :disabled="form.account_type === 'internal'" placeholder="Contoh: Redaksi Mitra Nusantara">
                        </div>
                        <div class="field dropdown drop-up" @click.outside="roleOpen = false" x-show="form.account_type === 'internal'" x-cloak>
                            <span>Role <i class="req">*</i></span>
                            <input type="hidden" name="role" x-model="form.role" required>
                            <button class="select-trigger" type="button" @click="roleOpen = !roleOpen; accountTypeOpen = false" :aria-expanded="roleOpen">
                                <span :class="!currentRole() && 'placeholder'" x-text="currentRole()?.label || 'Pilih peran'"></span>
                                <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div class="dropdown-menu" x-show="roleOpen" x-cloak>
                                <template x-for="role in roles" :key="role.value">
                                    <button
                                        class="dropdown-option"
                                        type="button"
                                        :class="form.role === role.value && 'is-selected'"
                                        @click="form.role = role.value; roleOpen = false"
                                    >
                                        <span class="flex-1" x-text="role.label"></span>
                                        <svg x-show="form.role === role.value" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="field" x-show="form.account_type === 'external'" x-cloak>
                            <span>Role</span>
                            <input class="input bg-paper-alt" value="Editor (otomatis)" disabled>
                            <span class="text-xs font-normal text-ink-soft">Akun eksternal selalu memakai role Editor dengan ruang terbatas.</span>
                        </div>
                        <div class="field">
                            <span>Status akun</span>
                            <label class="account-toggle" :class="form.is_active ? 'is-on' : 'is-off'">
                                <input class="sr-only" type="checkbox" name="is_active" value="1" x-model="form.is_active">
                                <span class="account-toggle-track"><span class="account-toggle-knob"></span></span>
                                <span class="account-toggle-copy">
                                    <strong x-text="form.is_active ? 'Akun Aktif' : 'Akun Nonaktif'"></strong>
                                    <small x-text="form.is_active ? 'Pengguna dapat login ke panel redaksi.' : 'Akses login pengguna sedang dibekukan.'"></small>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-section" x-show="editing" x-cloak>
                    <div class="section-heading">
                        <b class="section-badge">05</b>
                        <div>
                            <p class="section-title">RIWAYAT AKUN</p>
                            <p class="section-hint">Aktivitas login, logout, dan perubahan yang tercatat untuk pengguna ini.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="history-summary">
                            <span class="admin-badge">Berhasil masuk: <b x-text="historyStats.login_success ?? 0"></b></span>
                            <span class="admin-badge">Gagal masuk: <b x-text="historyStats.login_failed ?? 0"></b></span>
                            <span class="admin-badge">Keluar: <b x-text="historyStats.logout ?? 0"></b></span>
                            <span class="admin-badge">Masuk terakhir: <b x-text="historyStats.last_login_at || '-'"></b></span>
                        </div>
                        <p class="text-xs text-ink-soft" x-show="historyLoading">Memuat riwayat…</p>
                        <p class="form-error" x-show="historyError" x-cloak x-text="historyError"></p>
                        <div class="history-grid">
                            <div class="history-panel">
                                <h4>Login &amp; Logout</h4>
                                <ul>
                                    <template x-for="entry in loginHistory" :key="`login-${entry.id}`">
                                        <li>
                                            <span class="history-title" x-text="entry.title"></span>
                                            <small x-text="`${entry.created_at || '-'} · IP ${entry.ip_address || '-'}`"></small>
                                            <p x-text="entry.description"></p>
                                        </li>
                                    </template>
                                    <li x-show="!historyLoading && !loginHistory.length"><p>Belum ada aktivitas login.</p></li>
                                </ul>
                            </div>
                            <div class="history-panel">
                                <h4>Aktivitas Terbaru</h4>
                                <ul>
                                    <template x-for="entry in activityHistory" :key="`activity-${entry.id}`">
                                        <li>
                                            <span class="history-title" x-text="entry.title"></span>
                                            <small x-text="`${entry.created_at || '-'} · ${entry.subject_label || '-'}`"></small>
                                            <p x-text="entry.description"></p>
                                        </li>
                                    </template>
                                    <li x-show="!historyLoading && !activityHistory.length"><p>Belum ada aktivitas tercatat.</p></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-foot">
                    <span class="shortcut-hint">Simpan cepat <kbd>Ctrl</kbd> + <kbd>Enter</kbd></span>
                    <div class="flex gap-3">
                        <button class="admin-btn admin-btn-ghost" type="button" @click="closeForm()">Batal</button>
                        <button class="admin-btn admin-btn-dark" type="submit">Simpan Pengguna</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal hapus pengguna --}}
    <div class="modal-overlay" x-show="deleteOpen" x-cloak role="dialog" aria-modal="true">
        <div class="modal-backdrop" @click="deleteOpen = false"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="deleteOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="deleteOpen = false">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 class="mt-4 font-serif text-2xl font-bold text-ink">Hapus pengguna?</h2>
            <p class="mt-2 text-sm text-ink-soft"><strong x-text="deleteTitle"></strong> akan dihapus dari sistem.</p>
            <form class="mt-6 flex justify-center gap-3" method="POST" :action="deleteAction">
                @csrf
                @method('DELETE')
                <button class="admin-btn admin-btn-ghost" type="button" @click="deleteOpen = false">Batal</button>
                <button class="admin-btn admin-btn-danger" type="submit">Hapus</button>
            </form>
        </div>
    </div>
</div>
@endsection
