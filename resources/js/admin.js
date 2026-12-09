import Alpine from 'alpinejs';
import $ from 'jquery';
import 'summernote/dist/summernote-lite.css';
window.$ = window.jQuery = $;
const summernoteReady = import('summernote/dist/summernote-lite.js');
window.Alpine = Alpine;

// Satu animasi loading untuk semua tombol submit dan input file di panel.
// Tidak mengubah isi tombol agar binding Alpine tetap utuh; teks dan spinner
// digambar lewat CSS dari atribut data-loading-text.
const restoreSubmitButton = (button) => {
    if (!button?.dataset?.loading) return;
    delete button.dataset.loading;
    delete button.dataset.loadingText;
    button.classList.remove('is-loading');
    button.removeAttribute('aria-busy');
    button.disabled = false;
};

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form || form.tagName !== 'FORM' || form.method === 'get' || form.hasAttribute('data-no-loading')) return;

    const button = [...form.querySelectorAll('[type="submit"]')].find((item) => !item.disabled)
        ?? form.querySelector('[type="submit"]');
    if (!button || button.dataset.loading) return;

    button.dataset.loading = '1';
    button.dataset.loadingText = form.dataset.loadingLabel || button.dataset.loadingLabel || 'Menyimpan...';
    button.classList.add('is-loading');
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    setTimeout(() => {
        if (button.isConnected && button.dataset.loading) restoreSubmitButton(button);
    }, 12000);
}, true);

window.addEventListener('pageshow', () => {
    document.querySelectorAll('.is-loading').forEach(restoreSubmitButton);
    document.querySelectorAll('.is-uploading').forEach((zone) => zone.classList.remove('is-uploading'));
});

document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[data-loading-label]') : null;
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey) return;
    if (link.dataset.loading) {
        event.preventDefault();
        return;
    }
    event.preventDefault();
    link.dataset.loading = '1';
    link.dataset.loadingText = link.dataset.loadingLabel;
    link.classList.add('is-loading');
    link.setAttribute('aria-busy', 'true');
    const destination = link.href;
    setTimeout(() => { window.location.href = destination; }, 180);
});

// Progress bar upload gambar: langsung ke 80% agar terasa cepat, lalu selesai
// dengan status. Dipakai bersama oleh artikel, Summernote, video, iklan, dan akun.
const uploadBar = (zone) => {
    let bar = zone.querySelector(':scope > .upload-progress');
    if (!bar) {
        bar = document.createElement('div');
        bar.className = 'upload-progress';
        bar.setAttribute('aria-live', 'polite');
        bar.innerHTML = '<div class="upload-progress-track"><span class="upload-progress-fill"></span></div>'
            + '<div class="upload-progress-meta"><span class="upload-progress-status"></span><span class="upload-progress-percent"></span></div>';
        zone.appendChild(bar);
    }
    return bar;
};

const uploadReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const clearUploadTimers = (zone) => {
    clearTimeout(zone._kronikaUploadTimer);
    clearTimeout(zone._kronikaFadeTimer);
};

window.kronikaUpload = {
    begin(zone, label = 'Mengunggah gambar...') {
        if (!zone) return;
        clearUploadTimers(zone);
        zone.classList.add('is-uploading');
        const bar = uploadBar(zone);
        bar.classList.remove('is-done', 'is-error', 'is-fading');
        const fill = bar.querySelector('.upload-progress-fill');
        const percent = bar.querySelector('.upload-progress-percent');
        fill.style.width = '0%';
        percent.textContent = '0%';
        bar.querySelector('.upload-progress-status').textContent = label;
        const generation = zone._kronikaUploadGeneration = (zone._kronikaUploadGeneration || 0) + 1;
        const advance = () => {
            if (zone._kronikaUploadGeneration !== generation || !bar.isConnected) return;
            fill.style.width = '80%';
            percent.textContent = '80%';
        };
        if (uploadReducedMotion()) advance();
        else requestAnimationFrame(() => requestAnimationFrame(advance));
    },
    // Untuk XHR sungguhan: 80% saat mulai, naik sampai 98% mengikuti progress.
    update(zone, ratio, label) {
        if (!zone) return;
        const clamped = Math.max(0, Math.min(1, Number(ratio) || 0));
        const eased = 1 - (1 - clamped) ** 2;
        const percent = 80 + Math.round(eased * 18);
        const bar = uploadBar(zone);
        bar.querySelector('.upload-progress-fill').style.width = percent + '%';
        bar.querySelector('.upload-progress-percent').textContent = percent + '%';
        if (label) bar.querySelector('.upload-progress-status').textContent = label;
    },
    finish(zone, label = 'Selesai') {
        if (!zone) return;
        clearUploadTimers(zone);
        zone._kronikaUploadGeneration = (zone._kronikaUploadGeneration || 0) + 1;
        zone.classList.remove('is-uploading');
        const bar = uploadBar(zone);
        bar.classList.remove('is-error', 'is-fading');
        bar.classList.add('is-done');
        bar.querySelector('.upload-progress-fill').style.width = '100%';
        bar.querySelector('.upload-progress-percent').textContent = '100%';
        bar.querySelector('.upload-progress-status').textContent = label;
        const reduced = uploadReducedMotion();
        const fadeDelay = reduced ? 0 : 650;
        zone._kronikaFadeTimer = setTimeout(() => bar.classList.add('is-fading'), fadeDelay);
        zone._kronikaUploadTimer = setTimeout(() => bar.remove(), fadeDelay + (reduced ? 0 : 450));
    },
    fail(zone, label = 'Gagal mengunggah') {
        if (!zone) return;
        clearUploadTimers(zone);
        zone._kronikaUploadGeneration = (zone._kronikaUploadGeneration || 0) + 1;
        zone.classList.remove('is-uploading');
        const bar = uploadBar(zone);
        bar.classList.remove('is-done', 'is-fading');
        bar.classList.add('is-error');
        bar.querySelector('.upload-progress-status').textContent = label;
        const fadeDelay = uploadReducedMotion() ? 0 : 1900;
        zone._kronikaFadeTimer = setTimeout(() => bar.classList.add('is-fading'), fadeDelay);
        zone._kronikaUploadTimer = setTimeout(() => bar.remove(), fadeDelay + 450);
    },
};

document.addEventListener('change', (event) => {
    const input = event.target instanceof Element ? event.target.closest('input[type="file"]') : null;
    if (!input || !input.files?.length) return;
    const zone = input.closest('[data-upload-zone], .profile-upload-card, .dropzone, .image-upload');
    // Dropzone artikel mengelola baranya sendiri agar pratinjau hanya muncul
    // setelah progress selesai. Hindari double timer dari listener umum.
    if (!zone || zone.hasAttribute('data-upload-manual')) return;
    window.kronikaUpload.begin(zone, 'Menyiapkan pratinjau...');
    clearUploadTimers(zone);
    zone._kronikaUploadTimer = setTimeout(() => window.kronikaUpload.finish(zone, 'Selesai'), 900);
});

window.adminRestoreSubmitButton = restoreSubmitButton;

// Keep page underneath modal locked. MutationObserver catches every Alpine x-show modal,
// including nested keyword/Summernote dialogs and logout/user dialogs.
const syncModalLock = () => {
    const open = [...document.querySelectorAll('.modal-overlay, [role="dialog"]')]
        .some((element) => getComputedStyle(element).display !== 'none' && !element.hasAttribute('hidden'));
    document.body.classList.toggle('modal-open', open);
};
const modalObserver = new MutationObserver(syncModalLock);
document.addEventListener('DOMContentLoaded', () => {
    // Observe Alpine x-show style only. Watching class also watches body.modal-open
    // and creates a feedback loop that makes overlay flicker.
    modalObserver.observe(document.body, { attributes: true, attributeFilter: ['style'], subtree: true });
    syncModalLock();
});
window.addEventListener('pagehide', () => document.body.classList.remove('modal-open'));

// A toast belongs to the page that created it. Retire it the moment any form
// is submitted so it cannot reappear before the next page has loaded.
window.addEventListener('submit', () => window.dispatchEvent(new CustomEvent('admin-hide-toast')), true);

window.adminLayout = (account = {}) => ({
    sidebarCollapsed: localStorage.getItem('kronika:admin-sidebar') === 'collapsed',
    mobileOpen: false,
    notificationsOpen: false,
    logoutOpen: false,
    accountOpen: false,
    account: account,
    accountForm: {
        name: account.name || '',
        email: account.email || '',
        password: '',
        password_confirmation: '',
    },
    accountAvatar: null,
    accountAvatarName: '',
    accountAvatarActive: false,
    hasNewNotifications: true,
    init() {},
    openAccount() {
        this.accountForm = {
            name: this.account.name || '',
            email: this.account.email || '',
            password: '',
            password_confirmation: '',
        };
        this.accountAvatar = this.account.avatar_url || null;
        this.accountAvatarName = '';
        this.accountAvatarActive = false;
        this.notificationsOpen = false;
        this.accountOpen = true;
        this.$nextTick(() => this.$refs.accountName?.focus());
    },
    selectAccountAvatar(file) {
        if (!file || !file.type.startsWith('image/')) return;
        if (this.accountAvatar?.startsWith('blob:')) URL.revokeObjectURL(this.accountAvatar);
        this.accountAvatarName = file.name;
        this.accountAvatar = URL.createObjectURL(file);
        this.accountAvatarActive = false;
    },
    accountAvatarSelected(event) {
        this.selectAccountAvatar(event.target.files?.[0]);
        event.target.value = '';
    },
    accountAvatarDropped(event) {
        this.accountAvatarActive = false;
        this.selectAccountAvatar(event.dataTransfer?.files?.[0]);
    },
    clearAccountAvatar() {
        if (this.accountAvatar?.startsWith('blob:')) URL.revokeObjectURL(this.accountAvatar);
        this.accountAvatar = null;
        this.accountAvatarName = '';
        this.accountAvatarActive = false;
        if (this.$refs.accountAvatarInput) this.$refs.accountAvatarInput.value = '';
    },
    submitAccount() {
        if (this.accountOpen) this.$refs.accountForm?.requestSubmit();
    },
    closeAccount() {
        this.clearAccountAvatar();
        this.accountOpen = false;
    },
    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        localStorage.setItem('kronika:admin-sidebar', this.sidebarCollapsed ? 'collapsed' : 'expanded');
    },
    toggleDrawer() {
        if (window.innerWidth < 1024) {
            this.mobileOpen = !this.mobileOpen;
            return;
        }
        this.toggleSidebar();
    },
    closeAll() {
        this.notificationsOpen = false;
        this.logoutOpen = false;
        if (this.accountOpen) this.closeAccount();
        this.mobileOpen = false;
    },
});

/** Bulk action reusable by every admin list (Artikel, Breaking News, Video, Iklan, Pengguna). */
window.adminBulk = (config = {}) => ({
    action: config.action || '',
    clearAction: config.clearAction || '',
    ids: (config.ids || []).map(String),
    label: config.label || 'item',
    total: Number(config.total || 0),
    selected: [],
    confirmOpen: false,
    confirmAction: '',
    confirmTitle: '',
    confirmMessage: '',
    confirmLabel: 'Hapus',
    clearMode: false,
    get selectedCount() { return this.selected.length; },
    // Bulk aktif otomatis begitu checkbox baris dipilih; tidak ada tombol toggle.
    get bulkMode() { return this.selectedCount > 0; },
    get allSelected() { return this.ids.length > 0 && this.selectedCount === this.ids.length; },
    get confirmIds() { return this.clearMode ? [] : this.selected; },
    clearSelection() {
        this.selected = [];
        this.confirmOpen = false;
    },
    isSelected(id) { return this.selected.includes(String(id)); },
    toggleSelected(id) {
        const value = String(id);
        this.selected = this.isSelected(value)
            ? this.selected.filter((item) => item !== value)
            : [...this.selected, value];
    },
    toggleAll(event) {
        this.selected = event.target.checked ? [...this.ids] : [];
    },
    prepare(action, title, message, clearMode = false) {
        this.confirmAction = action;
        this.confirmTitle = title;
        this.confirmMessage = message;
        this.clearMode = clearMode;
        this.confirmOpen = true;
    },
    askBulk() {
        if (this.selectedCount === 0) return;
        this.prepare(
            this.action,
            'Hapus ' + this.selectedCount + ' ' + this.label + '?',
            this.selectedCount + ' ' + this.label + ' yang dipilih akan dipindahkan ke sampah dan dapat diurungkan.'
        );
    },
    askClear() {
        if (!this.clearAction || this.total === 0) return;
        this.prepare(
            this.clearAction,
            'Kosongkan semua ' + this.label + '?',
            'Seluruh ' + this.total + ' ' + this.label + ' akan dipindahkan ke sampah dan dapat diurungkan.'
        );
    },
    closeConfirm() {
        this.confirmOpen = false;
    },
});

// Toast enters after a short delay so it is noticed after a page refresh,
// slides in from the right, and pauses while the pointer or keyboard is on it.
window.adminToast = (duration = 9000, delay = 1500) => ({
    show: false,
    duration,
    delay,
    paused: false,
    remaining: duration,
    startedAt: 0,
    timer: null,
    enterTimer: null,
    init() {
        const arm = () => {
            this.enterTimer = setTimeout(() => {
                this.show = true;
                this.start();
            }, this.delay);
        };
        if (document.readyState === 'complete') {
            arm();
        } else {
            window.addEventListener('load', arm, { once: true });
        }
    },
    start() {
        this.startedAt = Date.now();
        this.timer = setTimeout(() => this.close(), this.remaining);
    },
    pause() {
        if (this.paused || !this.show) return;
        clearTimeout(this.timer);
        this.remaining = Math.max(0, this.remaining - (Date.now() - this.startedAt));
        this.paused = true;
    },
    resume() {
        if (!this.paused || !this.show) return;
        this.paused = false;
        this.start();
    },
    close() {
        clearTimeout(this.timer);
        clearTimeout(this.enterTimer);
        this.show = false;
        this.$dispatch('admin-toast-closed');
    },
});

window.activityLog = () => ({
    detailOpen: false,
    detail: {},
    openDetail(payload) {
        this.detail = payload || {};
        this.detailOpen = true;
    },
});

const youtubeIdFrom = (value) => {
    const raw = String(value || '').trim();
    if (/^[A-Za-z0-9_-]{11}$/.test(raw)) return raw;
    const match = raw.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/i);
    return match?.[1] || '';
};

const blankVideoForm = (categoryId = '') => ({
    id: null, title: '', video_category_id: categoryId, youtube: '',
    description: '', translations: {
        en: { description: '', is_ready: false },
        zh: { description: '', is_ready: false },
    },
    sort_order: 0, published_at: '', is_active: true,
});

const videoTranslationForm = (payload = {}) => Object.fromEntries(['en', 'zh'].map((locale) => [
    locale,
    {
        description: String(payload?.[locale]?.description ?? ''),
        is_ready: !!payload?.[locale]?.is_ready,
    },
]));

// Modal video di halaman indeks: kategori dropdown, pratinjau YouTube, dan deskripsi + terjemahan.
window.videoManager = (config = {}) => ({
    formOpen: false,
    deleteOpen: false,
    editing: false,
    deleteAction: '',
    deleteTitle: '',
    formAction: config.storeAction || '',
    storeAction: config.storeAction || '',
    baseAction: config.baseAction || '',
    categoryAction: config.categoryAction || '',
    categoryBaseAction: config.categoryBaseAction || '',
    categories: config.categories || [],
    firstCategory: config.firstCategory || '',
    filterCategory: config.filterCategory || '',
    filterActive: config.filterActive || '',
    filterCategoryOpen: false,
    filterActiveOpen: false,
    form: blankVideoForm(config.firstCategory || ''),
    categoryOpen: false,
    categoryModalOpen: false,
    categoryName: '',
    categoryError: '',
    categorySaving: false,
    categoryDeleteOpen: false,
    categoryDeleteName: '',
    categoryDeleteError: '',
    categoryDeleting: false,
    pendingDeleteCategory: null,

    init() {
        this.$nextTick(() => {
            if (config.initialOpen === 'create') this.openCreate();
            if (config.initialOpen === 'edit' && config.initialEdit) this.openEdit(config.initialEdit);
        });
    },

    get youtubeId() {
        return youtubeIdFrom(this.form.youtube);
    },
    get youtubeThumb() {
        return this.youtubeId ? `https://i.ytimg.com/vi/${this.youtubeId}/hqdefault.jpg` : '';
    },
    get youtubePreview() {
        if (!this.youtubeId) return '';
        const params = new URLSearchParams({ autoplay: '1', rel: '0', playsinline: '1' });
        if (typeof window !== 'undefined' && window.location?.origin) {
            params.set('origin', window.location.origin);
        }
        return `https://www.youtube.com/embed/${this.youtubeId}?${params.toString()}`;
    },
    get youtubeWatchUrl() {
        return this.youtubeId ? `https://www.youtube.com/watch?v=${this.youtubeId}` : '';
    },
    previewPlaying: false,
    startPreview() {
        if (this.youtubeId) this.previewPlaying = true;
    },
    stopPreview() {
        this.previewPlaying = false;
    },
    get submitLabel() {
        return this.editing ? 'Simpan Perubahan' : 'Simpan Video';
    },
    currentCategory() {
        return this.categories.find((category) => String(category.id) === String(this.form.video_category_id)) || null;
    },

    openCreate() {
        this.editing = false;
        this.formAction = this.storeAction;
        this.form = blankVideoForm(this.firstCategory);
        this.previewPlaying = false;
        this.categoryModalOpen = false;
        this.categoryDeleteOpen = false;
        this.deleteOpen = false;
        this.closeDropdowns();
        this.formOpen = true;
        this.initEditors();
    },

    openEdit(video) {
        this.editing = true;
        this.formAction = `${this.baseAction}/${video.id}`;
        this.form = {
            id: video.id,
            title: video.title || '',
            video_category_id: String(video.video_category_id || ''),
            youtube: video.youtube || '',
            description: video.description || '',
            translations: videoTranslationForm(video.translations),
            sort_order: video.sort_order ?? 0,
            published_at: video.published_at || '',
            is_active: !!video.is_active,
        };
        this.previewPlaying = false;
        this.categoryModalOpen = false;
        this.categoryDeleteOpen = false;
        this.deleteOpen = false;
        this.closeDropdowns();
        this.formOpen = true;
        this.initEditors();
    },

    initEditors() {
        this.$nextTick(() => setTimeout(() => {
            this.initDescriptionEditor();
            ['en', 'zh'].forEach((locale) => this.initTranslationEditor(locale));
        }, 120));
    },

    initDescriptionEditor() {
        window.initKronikaEditor({
            element: this.$refs.descriptionEditor,
            compact: true,
            simple: true,
            getCode: () => this.form.description,
            setCode: (value) => { this.form.description = value; },
        });
    },

    initTranslationEditor(locale) {
        const element = this.$refs[`translationDescription${locale.toUpperCase()}`];
        if (!element) return;
        window.initKronikaEditor({
            element,
            compact: true,
            simple: true,
            getCode: () => this.form.translations[locale].description,
            setCode: (value) => { this.form.translations[locale].description = value; },
        });
    },

    copyTranslation(locale) {
        const element = this.$refs[`translationDescription${locale.toUpperCase()}`];
        window.setKronikaTranslation(element, this.form.description || '');
    },

    syncEditor() {
        const code = window.syncKronikaEditor(this.$refs.descriptionEditor);
        if (code !== null) this.form.description = code;
        ['en', 'zh'].forEach((locale) => {
            const element = this.$refs[`translationDescription${locale.toUpperCase()}`];
            const translated = window.syncKronikaEditor(element);
            if (translated !== null) this.form.translations[locale].description = translated;
        });
    },

    submitForm() {
        if (!this.formOpen || this.categoryModalOpen || this.categoryDeleteOpen || this.deleteOpen) return;
        this.syncEditor();
        this.$refs.videoForm?.requestSubmit();
    },

    handleEscape() {
        if (this.categoryDeleteOpen) return void (this.categoryDeleteOpen = false);
        if (this.categoryModalOpen) return void (this.categoryModalOpen = false);
        if (this.deleteOpen) return void (this.deleteOpen = false);
        if (this.categoryOpen || this.filterCategoryOpen || this.filterActiveOpen) return this.closeDropdowns();
        if (this.formOpen) this.closeForm();
    },

    closeForm() {
        this.syncEditor();
        this.formOpen = false;
        this.categoryModalOpen = false;
        this.categoryDeleteOpen = false;
        this.closeDropdowns();
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    },

    chooseCategory(id) {
        this.form.video_category_id = String(id);
        this.categoryOpen = false;
    },

    openCategoryModal() {
        this.closeDropdowns();
        this.categoryName = '';
        this.categoryError = '';
        this.categoryModalOpen = true;
        this.$nextTick(() => this.$refs.newCategory?.focus());
    },

    async addCategory() {
        const name = (this.categoryName || '').trim();
        if (!name || this.categorySaving) return;
        this.categorySaving = true;
        this.categoryError = '';
        try {
            const response = await fetch(this.categoryAction, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                },
                body: JSON.stringify({ name, is_active: true, sort_order: 0 }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                this.categoryError = payload.errors?.name?.[0] || payload.message || 'Kategori gagal disimpan.';
                return;
            }
            this.categories = [...this.categories, {
                id: String(payload.id), name: payload.name, is_default: !!payload.is_default,
            }];
            this.form.video_category_id = String(payload.id);
            this.categoryName = '';
            this.categoryModalOpen = false;
            window.adminNotify?.({
                type: 'created',
                area: 'Video',
                title: 'Kategori ditambahkan',
                message: 'Kategori ' + payload.name + ' langsung dipilih untuk video ini.',
            });
        } catch (error) {
            this.categoryError = 'Tidak dapat menghubungi server.';
        } finally {
            this.categorySaving = false;
        }
    },

    askDeleteCategory(category) {
        if (category.is_default) return;
        this.pendingDeleteCategory = category;
        this.categoryDeleteName = `Kategori "${category.name}" akan dihapus.`;
        this.categoryDeleteError = '';
        this.categoryDeleteOpen = true;
    },

    async deleteCategory() {
        const category = this.pendingDeleteCategory;
        if (!category || this.categoryDeleting) return;
        this.categoryDeleting = true;
        this.categoryDeleteError = '';
        try {
            const response = await fetch(`${this.categoryBaseAction}/${category.id}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                this.categoryDeleteError = payload.message || 'Kategori gagal dihapus.';
                return;
            }
            this.categories = this.categories.filter((item) => String(item.id) !== String(category.id));
            if (String(this.form.video_category_id) === String(category.id)) {
                this.form.video_category_id = String(payload.fallback_id || this.categories[0]?.id || '');
            }
            this.categoryDeleteOpen = false;
            this.pendingDeleteCategory = null;
            window.adminNotify?.({
                type: 'deleted',
                area: 'Video',
                title: 'Kategori dihapus',
                message: 'Video terkait dipindahkan ke kategori default.',
            });
        } catch (error) {
            this.categoryDeleteError = 'Tidak dapat menghubungi server.';
        } finally {
            this.categoryDeleting = false;
        }
    },

    closeDropdowns() {
        this.categoryOpen = false;
        this.filterCategoryOpen = false;
        this.filterActiveOpen = false;
    },

    chooseFilter(kind, value) {
        this.closeDropdowns();
        if (kind === 'category') this.filterCategory = String(value || '');
        else if (kind === 'active') this.filterActive = String(value || '');
        this.$nextTick(() => this.$refs.filterForm?.submit());
    },

    filterLabel(kind) {
        if (kind === 'category') {
            if (!this.filterCategory) return 'Semua kategori';
            return this.categories.find((category) => String(category.id) === String(this.filterCategory))?.name || 'Semua kategori';
        }
        if (kind === 'active') {
            if (this.filterActive === '1') return 'Aktif';
            if (this.filterActive === '0') return 'Nonaktif';
            return 'Semua status';
        }
        return 'Semua';
    },
});

const blankAdForm = (slots = []) => ({
    id: null, name: '', slot: slots[0] || 'leaderboard', image_preview: '', target_url: '',
    starts_at: '', ends_at: '', sort_order: 0, is_active: true,
});

// Validasi gagal: pulihkan isian lama supaya pengguna tidak kehilangan pekerjaannya.
const initialAdForm = (config = {}) => {
    const base = blankAdForm(config.slots || []);
    if (!config.hasErrors) return base;

    const old = config.old || {};
    return {
        ...base,
        id: old.id ? Number(old.id) || null : null,
        name: old.name || '',
        slot: old.slot || base.slot,
        image_preview: old.image_preview || '',
        target_url: old.target_url || '',
        starts_at: old.starts_at || '',
        ends_at: old.ends_at || '',
        sort_order: old.sort_order ?? 0,
        is_active: !!old.is_active,
    };
};

// Modal iklan di halaman indeks: ukuran gambar terdeteksi otomatis saat unggah.
window.adManager = (config = {}) => ({
    formOpen: !!config.hasErrors,
    deleteOpen: false,
    editing: !!(config.hasErrors && config.old?.id),
    deleteAction: '',
    deleteTitle: '',
    formAction: config.hasErrors && config.old?.id
        ? `${config.baseAction}/${config.old.id}`
        : (config.storeAction || ''),
    storeAction: config.storeAction || '',
    baseAction: config.baseAction || '',
    baseSlots: config.slots || [],
    slots: (() => {
        const base = config.slots || [];
        const wanted = config.hasErrors ? config.old?.slot : null;
        return wanted && !base.includes(wanted) ? [...base, wanted] : base;
    })(),
    sizes: config.sizes || {},
    filterSlot: config.filterSlot || '',
    filterStatus: config.filterStatus || '',
    filterSlotOpen: false,
    filterStatusOpen: false,
    errors: config.errors || [],
    form: initialAdForm(config),
    imageName: '',
    imageSize: '',
    imageObjectUrl: null,

    init() {
        this.$nextTick(() => {
            if (config.initialOpen === 'create') this.openCreate();
            if (config.initialOpen === 'edit' && config.initialEdit) this.openEdit(config.initialEdit);
        });
    },

    get submitLabel() {
        return this.editing ? 'Simpan Perubahan' : 'Simpan Iklan';
    },

    get slotLabel() {
        const slot = this.form.slot || '';
        return slot ? slot.charAt(0).toUpperCase() + slot.slice(1) : 'Iklan';
    },

    get slotSize() {
        const size = this.sizes[this.form.slot];
        return Array.isArray(size) ? `${size[0]} × ${size[1]} px` : '';
    },

    get previewStyle() {
        const size = this.sizes[this.form.slot] || [970, 90];
        return `--ad-preview-ratio: ${size[0]} / ${size[1]}; --ad-preview-ratio-value: ${size[0] / size[1]}`;
    },

    openCreate() {
        this.editing = false;
        this.formAction = this.storeAction;
        this.slots = this.baseSlots;
        this.form = blankAdForm(this.slots);
        this.errors = [];
        this.resetImage();
        this.deleteOpen = false;
        this.closeDropdowns();
        this.formOpen = true;
    },

    openEdit(ad) {
        this.editing = true;
        this.formAction = `${this.baseAction}/${ad.id}`;
        this.slots = ad.slot && !this.baseSlots.includes(ad.slot)
            ? [...this.baseSlots, ad.slot]
            : this.baseSlots;
        this.form = {
            id: ad.id,
            name: ad.name || '',
            slot: ad.slot || this.slots[0] || 'leaderboard',
            image_preview: ad.image_url || '',
            target_url: ad.target_url || '',
            starts_at: ad.starts_at || '',
            ends_at: ad.ends_at || '',
            sort_order: ad.sort_order ?? 0,
            is_active: !!ad.is_active,
        };
        this.errors = [];
        this.resetImage();
        this.imageName = '';
        this.imageSize = ad.width && ad.height ? `${ad.width}×${ad.height}` : '';
        this.deleteOpen = false;
        this.closeDropdowns();
        this.formOpen = true;
    },

    imageSelected(event) {
        const file = event?.target?.files?.[0] || null;
        if (!file) return;
        this.imageName = file.name;
        this.imageSize = '';
        if (this.imageObjectUrl) URL.revokeObjectURL(this.imageObjectUrl);
        this.imageObjectUrl = URL.createObjectURL(file);
        this.form.image_preview = this.imageObjectUrl;

        const image = new Image();
        image.onload = () => {
            if (image.naturalWidth && image.naturalHeight) {
                this.imageSize = `${image.naturalWidth}×${image.naturalHeight}`;
            }
        };
        image.src = this.imageObjectUrl;
    },

    resetImage() {
        if (this.imageObjectUrl) URL.revokeObjectURL(this.imageObjectUrl);
        this.imageObjectUrl = null;
        this.imageName = '';
        this.imageSize = '';
        if (this.$refs.imageInput) this.$refs.imageInput.value = '';
    },

    submitForm() {
        if (!this.formOpen || this.deleteOpen) return;
        this.$refs.adForm?.requestSubmit();
    },

    handleEscape() {
        if (this.deleteOpen) return void (this.deleteOpen = false);
        if (this.filterSlotOpen || this.filterStatusOpen) return this.closeDropdowns();
        if (this.formOpen) this.closeForm();
    },

    closeForm() {
        this.formOpen = false;
        this.resetImage();
        this.closeDropdowns();
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    },

    closeDropdowns() {
        this.filterSlotOpen = false;
        this.filterStatusOpen = false;
    },

    chooseFilter(kind, value) {
        this.closeDropdowns();
        if (kind === 'slot') this.filterSlot = String(value || '');
        else if (kind === 'status') this.filterStatus = String(value || '');
        this.$nextTick(() => this.$refs.filterForm?.submit());
    },

    filterLabel(kind) {
        if (kind === 'slot') {
            if (!this.filterSlot) return 'Semua slot';
            return this.filterSlot.charAt(0).toUpperCase() + this.filterSlot.slice(1);
        }
        if (kind === 'status') {
            if (this.filterStatus === 'active') return 'Aktif';
            if (this.filterStatus === 'inactive') return 'Nonaktif';
            return 'Semua status';
        }
        return 'Semua';
    },
});

const adminToastIcons = {
    created: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9l-6-6Z"/><path d="M14 3v6h6M12 12v5M9.5 14.5h5"/></svg>',
    deleted: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/><path d="M10 11v5M14 11v5"/></svg>',
    error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 2.5 20h19L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg>',
};

// Isi kolom terjemahan dari konten Bahasa Indonesia tanpa menimpa status "siap tayang".
// Isi kolom terjemahan dari versi Bahasa Indonesia tanpa mengubah status "siap tayang".
window.setKronikaTranslation = (element, value) => {
    if (!element) return;
    if (window.jQuery?.fn?.summernote && $(element).next('.note-editor').length) {
        $(element).summernote('code', value);
    }
    element.value = value;
    element.dispatchEvent(new Event('input', { bubbles: true }));
};

window.copyArticleTranslation = (locale) => {
    const scope = document.querySelector('form[x-ref="articleForm"]') || document.querySelector('form');
    if (!scope) return;
    const field = (name) => Array.from(scope.querySelectorAll('input, textarea'))
        .find((element) => element.name === name);
    const canonical = (name) => field(name)?.value || '';
    const mainEditor = scope.querySelector('[x-ref="bodyEditor"]');
    const body = (mainEditor && window.jQuery?.fn?.summernote && $(mainEditor).next('.note-editor').length)
        ? $(mainEditor).summernote('code')
        : canonical('body');
    const setValue = (element, value, rich = false) => {
        if (!element) return;
        if (rich && window.jQuery?.fn?.summernote && $(element).next('.note-editor').length) {
            $(element).summernote('code', value);
        } else {
            element.value = value;
        }
        // Beri tahu Alpine (x-model) bahwa nilai berubah dari luar.
        element.dispatchEvent(new Event('input', { bubbles: true }));
    };
    setValue(field(`translations[${locale}][title]`), canonical('title'));
    setValue(field(`translations[${locale}][body]`), body, true);
    const ready = field(`translations[${locale}][is_ready]`);
    if (ready) {
        ready.checked = false;
        ready.dispatchEvent(new Event('change', { bubbles: true }));
    }
};

// Client-side counterpart of <x-admin.toast />. Inline actions use the same
// markup, animation and timing so every success looks identical to flashed toasts.
window.adminNotify = ({ type = 'created', area = 'Sistem', title = 'Berhasil', message = '', details = [] } = {}) => {
    const kind = adminToastIcons[type] ? type : 'error';
    let stack = document.querySelector('.admin-toast-stack');
    if (!stack) {
        stack = document.createElement('div');
        stack.className = 'admin-toast-stack';
        document.body.appendChild(stack);
    }

    const toast = document.createElement('div');
    toast.className = `admin-toast admin-toast--${kind}`;
    toast.setAttribute('x-cloak', '');
    toast.setAttribute('x-data', 'adminToast(9000, 0)');
    toast.setAttribute('@mouseenter', 'pause()');
    toast.setAttribute('@mouseleave', 'resume()');
    toast.setAttribute('@focusin', 'pause()');
    toast.setAttribute('@focusout', 'resume()');
    toast.setAttribute('@keydown.escape.window', 'close()');
    toast.setAttribute('@admin-hide-toast.window', 'close()');
    toast.setAttribute('x-show', 'show');
    toast.setAttribute('x-transition:enter', 'admin-toast-enter');
    toast.setAttribute('x-transition:leave', 'admin-toast-leave');
    toast.setAttribute('role', 'status');
    toast.setAttribute('aria-live', 'polite');
    toast.innerHTML = `
        <div class="admin-toast-main">
            <span class="admin-toast-icon" aria-hidden="true">${adminToastIcons[kind]}</span>
            <div class="admin-toast-copy">
                <div class="admin-toast-meta">
                    <span class="admin-toast-area"></span>
                    <span class="admin-toast-dot"></span>
                    <time></time>
                    <span class="admin-toast-hint">Arahkan kursor untuk jeda</span>
                </div>
                <strong></strong>
                <span class="admin-toast-message"></span>
            </div>
            <button class="admin-toast-close" type="button" @click="close()" aria-label="Tutup notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div class="admin-toast-progress" aria-hidden="true">
            <span :style="\`--toast-duration: \${duration}ms; animation-play-state: \${!show || paused ? 'paused' : 'running'}\`"></span>
        </div>
    `;
    toast.querySelector('.admin-toast-area').textContent = area;
    toast.querySelector('.admin-toast-copy strong').textContent = title;
    toast.querySelector('.admin-toast-message').textContent = message;
    toast.querySelector('time').textContent = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

    if (Array.isArray(details) && details.length) {
        const box = document.createElement('div');
        box.className = 'admin-toast-details';
        details.slice(0, 4).forEach((change) => {
            const row = document.createElement('div');
            row.className = 'admin-toast-detail';
            const field = document.createElement('span');
            field.className = 'admin-toast-detail-field';
            field.textContent = change.field || 'Perubahan';
            const values = document.createElement('span');
            values.className = 'admin-toast-detail-values';
            const oldValue = document.createElement('del');
            oldValue.textContent = change.old || '-';
            const arrow = document.createElement('span');
            arrow.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
            const newValue = document.createElement('b');
            newValue.textContent = change.new || '-';
            values.append(oldValue, arrow.firstElementChild, newValue);
            row.append(field, values);
            box.appendChild(row);
        });
        if (details.length > 4) {
            const more = document.createElement('p');
            more.className = 'admin-toast-detail-more';
            more.textContent = `+ ${details.length - 4} perubahan lain tercatat di riwayat aktivitas.`;
            box.appendChild(more);
        }
        toast.querySelector('.admin-toast-progress').before(box);
    }

    toast.addEventListener('admin-toast-closed', () => setTimeout(() => toast.remove(), 400));

    stack.appendChild(toast);
    while (stack.children.length > 3) stack.firstElementChild.remove();
    window.Alpine?.initTree(toast);
};

// Ekspor laporan: unduh lewat fetch agar status tombol hanya berubah setelah
// berkas benar-benar diterima browser (bukan sekadar saat klik dimulai).
window.reportDownload = (config = {}) => ({
    busy: '',
    done: '',
    csvUrl: config.csvUrl || '',
    pdfUrl: config.pdfUrl || '',

    label(kind) {
        if (this.busy === kind) return 'Menyiapkan…';
        if (this.done === kind) return 'Berhasil';
        return kind === 'pdf' ? 'Unduh PDF' : 'Ekspor CSV';
    },

    async download(kind) {
        if (this.busy) return;
        const url = kind === 'pdf' ? this.pdfUrl : this.csvUrl;
        const fallback = kind === 'pdf' ? 'laporan.pdf' : 'laporan.csv';
        this.busy = kind;
        this.done = '';

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: kind === 'pdf' ? 'application/pdf' : 'text/csv' },
            });
            const contentType = response.headers.get('Content-Type') || '';
            if (!response.ok || contentType.includes('text/html')) {
                throw new Error(contentType.includes('text/html') ? 'Sesi berakhir. Silakan masuk kembali.' : 'Berkas gagal disiapkan.');
            }

            const blob = await response.blob();
            const disposition = response.headers.get('Content-Disposition') || '';
            const named = disposition.match(/filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i);
            const raw = named ? (named[1] || named[2] || '') : '';
            const filename = raw ? decodeURIComponent(raw.trim().replace(/^"|"$/g, '')) : fallback;

            const objectUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = objectUrl;
            link.download = filename;
            link.rel = 'noopener';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);

            this.done = kind;
            window.adminNotify?.({
                type: 'created',
                area: 'Laporan',
                title: kind === 'pdf' ? 'PDF berhasil diunduh' : 'CSV berhasil diekspor',
                message: filename,
            });
            setTimeout(() => { if (this.done === kind) this.done = ''; }, 5000);
        } catch (error) {
            window.adminNotify?.({
                type: 'error',
                area: 'Laporan',
                title: 'Unduhan gagal',
                message: error?.message || 'Coba lagi beberapa saat.',
            });
        } finally {
            this.busy = '';
        }
    },
});

// Keyboard focus stays inside the newest visible dialog. Without this, Tab can
// reach controls behind an overlay and make the browser scroll/jump the page.
const FOCUSABLE = [
    'a[href]', 'button:not([disabled])', 'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])', 'textarea:not([disabled])', '[tabindex]:not([tabindex="-1"])',
    '[contenteditable="true"]', '.note-editable',
].join(',');
const dialogVisible = (element) => {
    if (!element || element.hasAttribute('hidden') || element.getAttribute('aria-hidden') === 'true') return false;
    return element.getClientRects().length > 0 && getComputedStyle(element).visibility !== 'hidden';
};
const topDialog = () => {
    const dialogs = [...document.querySelectorAll('.modal-overlay, [role="dialog"]')].filter(dialogVisible);
    return dialogs[dialogs.length - 1] || null;
};
const dialogFocusables = (dialog) => [...dialog.querySelectorAll(FOCUSABLE)].filter((element) => {
    return element.getClientRects().length > 0
        && getComputedStyle(element).visibility !== 'hidden'
        && (element.classList.contains('note-editable') || element.tabIndex !== -1);
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Tab') return;
    const dialog = topDialog();
    if (!dialog) return;
    const items = dialogFocusables(dialog);
    if (!items.length) return void event.preventDefault();
    const first = items[0];
    const last = items[items.length - 1];
    const active = document.activeElement;
    if (!dialog.contains(active)) {
        event.preventDefault();
        first.focus();
    } else if (event.shiftKey && active === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
    }
}, true);
document.addEventListener('focusin', (event) => {
    const dialog = topDialog();
    if (!dialog || dialog.contains(event.target)) return;
    dialogFocusables(dialog)[0]?.focus();
});

// Tab inside the rich text editor should indent the caret. Left alone, the
// browser skips the contenteditable (tabindex="-1") and lands on the modal
// footer, which looks like the editor "does nothing".
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Tab' || event.shiftKey || event.ctrlKey || event.metaKey || event.altKey) return;
    const editable = event.target instanceof Element ? event.target.closest('.note-editable') : null;
    if (!editable || !editable.isContentEditable) return;
    event.preventDefault();
    event.stopPropagation();
    const $editor = window.$(editable);
    if ($editor.next('.note-editor').length) $editor.summernote('insertText', '    ');
    else document.execCommand('insertText', false, '    ');
}, true);

// One shared blank-space signal closes every custom dropdown on the page.
// Clicking inside a .dropdown is ignored so its own handler still decides.
document.addEventListener('click', (event) => {
    if (event.target instanceof Element && event.target.closest('.dropdown')) return;
    window.dispatchEvent(new CustomEvent('admin:close-dropdowns'));
}, true);


// Satu konfigurasi Summernote untuk isi artikel, terjemahan, dan deskripsi video.
window.initKronikaEditor = (config = {}) => {
    const {
        element, getCode, setCode, compact = false, simple = false, attempt = 0,
    } = config;
    if (!element) return Promise.resolve();
    return summernoteReady.then(() => new Promise((resolve) => {
        if (!window.jQuery?.fn?.summernote) {
            if (attempt < 10) {
                setTimeout(() => resolve(window.initKronikaEditor({ ...config, attempt: attempt + 1 })), 100);
                return;
            }
            resolve();
            return;
        }
        if (!$(element).next('.note-editor').length) {
            $(element).summernote({
                height: compact ? 260 : 520,
                minHeight: compact ? 180 : 360,
                maxHeight: compact ? 380 : 620,
                dialogsInBody: true,
                toolbar: [
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['fontsize', ['fontsize']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ...(simple ? [] : [['insert', ['kronikaLink', 'kronikaPicture']]]),
                    ['misc', ['undo', 'redo', 'fullscreen']],
                ],
                buttons: simple ? {} : {
                    kronikaLink: (context) => $.summernote.ui.button({
                        contents: '<i class="note-icon-link"></i>',
                        tooltip: 'Sisipkan tautan',
                        click: () => {
                            window.__kronikaSN = { context, type: 'link' };
                            context.invoke('editor.saveRange');
                            window.dispatchEvent(new CustomEvent('kronika:link'));
                        },
                    }).render(),
                    kronikaPicture: (context) => $.summernote.ui.button({
                        contents: '<i class="note-icon-picture"></i>',
                        tooltip: 'Sisipkan gambar',
                        click: () => {
                            window.__kronikaSN = { context, type: 'picture' };
                            context.invoke('editor.saveRange');
                            window.dispatchEvent(new CustomEvent('kronika:picture'));
                        },
                    }).render(),
                },
                callbacks: {
                    onChange: (contents) => setCode?.(contents),
                },
            });
        }
        $(element).summernote('code', getCode?.() || '');

        const $note = $(element).next('.note-editor');
        $note.find('.note-editable').attr('tabindex', '0');
        const labels = {
            link: 'Sisipkan tautan',
            picture: 'Sisipkan gambar',
            unorderedlist: 'Daftar tidak berurutan (bullet)',
            orderedlist: 'Daftar berurutan (angka)',
            paragraph: 'Paragraf biasa',
            'align-outdent': 'Kurangi indentasi',
            'align-indent': 'Tambah indentasi',
            undo: 'Urungkan',
            redo: 'Ulangi',
            'arrows-alt': 'Layar penuh',
        };
        $note.find('.note-toolbar button').each((_, button) => {
            const icon = button.querySelector('i[class*="note-icon-"]');
            const key = icon ? icon.className.match(/note-icon-([\w-]+)/)?.[1] : null;
            const label = key ? (labels[key] || key.replace(/-/g, ' ')) : button.dataset.originalTitle;
            if (label) {
                button.title = label;
                button.setAttribute('aria-label', label);
            }
        });
        resolve();
    }));
};

window.syncKronikaEditor = (element) => {
    if (!element || !window.jQuery?.fn?.summernote) return null;
    if ($(element).next('.note-editor').length) return $(element).summernote('code');
    return element.value || null;
};

window.articleManager = (initial = {}) => ({
    formOpen: false,
    deleteOpen: false,
    editing: false,
    deleteAction: '',
    deleteTitle: '',
    formAction: initial.storeAction || '',
    storeAction: initial.storeAction || '',
    baseAction: initial.baseAction || '',
    firstChannel: initial.firstChannel || '',
    firstAuthor: initial.firstAuthor || '',
    channels: initial.channels || [],
    authors: initial.authors || [],
    canManageChannels: !!initial.canManageChannels,
    authorOpen: false,
    channelOpen: false,
    statusOpen: false,
    filterChannel: initial.filterChannel || '',
    filterStatus: initial.filterStatus || '',
    filterChannelOpen: false,
    filterStatusOpen: false,
    tags: initial.tags || [],
    statuses: initial.statuses || [],
    canManageStatus: !!initial.canManageStatus,
    canManageEditorialFlags: !!initial.canManageEditorialFlags,
    canManageKeywords: !!initial.canManageKeywords,
    selectedKeywords: [],
    keywordOpen: false,
    keywordModalOpen: false,
    keywordInfoOpen: false,
    keywordName: '',
    keywordError: '',
    keywordSaving: false,
    channelModalOpen: false,
    channelName: '',
    channelError: '',
    channelSaving: false,
    confirmDeleteOpen: false,
    pendingDelete: null,
    deletingList: false,
    channelAction: initial.channelAction || '',
    channelBaseAction: initial.channelBaseAction || '',
    linkModalOpen: false,
    linkForm: { text: '', url: '' },
    imageModalOpen: false,
    imageForm: { url: '', alt: '' },
    imageUploadAction: initial.imageUploadAction || '',
    imageDragActive: false,
    imageUploading: false,
    imageUploadError: '',
    imageUploadName: '',
    imagePendingUrl: '',
    imageUploadTimer: null,
    imageUploadStartedAt: 0,
    initialOpen: initial.initialOpen || '',
    dragActive: false,
    mediaItems: [],
    mediaInput: null,
    mediaPayload: null,
    mediaUploadTimer: null,
    keywordAction: initial.keywordAction || '',
    form: {
        title: '', image_caption: '', keywords: '', body: '',
        channel_id: '', author_id: '', image_url: '', status: 'draft',
        is_featured: false, is_editors_pick: false, is_opinion: false,
        show_in_lensa: false,
        translations: {
            en: { title: '', body: '', is_ready: false },
            zh: { title: '', body: '', is_ready: false },
        },
    },

    emptyTranslations() {
        return {
            en: { title: '', body: '', is_ready: false },
            zh: { title: '', body: '', is_ready: false },
        };
    },

    init() {
        window.addEventListener('kronika:link', () => this.openLinkModal());
        window.addEventListener('kronika:picture', () => this.openImageModal());
        this.$nextTick(() => {
            if (this.initialOpen === 'create') this.openCreate();
            if (this.initialOpen === 'edit' && initial.initialEdit) this.openEdit(initial.initialEdit);
        });
    },

    openCreate() {
        this.editing = false;
        this.formAction = this.storeAction;
        this.form = {
            title: '', body: '', image_caption: '', keywords: '',
            channel_id: this.firstChannel, author_id: this.firstAuthor, image_url: '',
            status: this.statuses[0]?.value || 'draft',
            is_featured: false, is_editors_pick: false, is_opinion: false,
            show_in_lensa: false,
            translations: this.emptyTranslations(),
        };
        this.selectedKeywords = [];
        this.resetMedia();
        this.authorOpen = false;
        this.channelOpen = false;
        this.statusOpen = false;
        this.keywordOpen = false;
        this.keywordInfoOpen = false;
        this.channelModalOpen = false;
        this.cancelDeleteList();
        this.formOpen = true;
        this.$nextTick(() => setTimeout(() => this.initEditor(), 120));
    },

    openEdit(article) {
        this.editing = true;
        this.formAction = `${this.baseAction}/${article.id}`;
        this.form = {
            title: article.title || '',
            body: article.body || '',
            image_caption: article.image_caption || '',
            keywords: article.keywords || '',
            channel_id: String(article.channel_id),
            author_id: String(article.author_id),
            image_url: article.image_url || '',
            status: this.statusAllowed(article.status) ? article.status : (this.statuses[0]?.value || 'draft'),
            is_featured: !!article.is_featured,
            is_editors_pick: !!article.is_editors_pick,
            is_opinion: !!article.is_opinion,
            show_in_lensa: !!article.show_in_lensa,
            translations: {
                en: { ...(article.translations?.en || { title: '', body: '', is_ready: false }) },
                zh: { ...(article.translations?.zh || { title: '', body: '', is_ready: false }) },
            },
        };
        this.selectedKeywords = this.parseKeywords(article.keywords);
        this.resetMedia(article.media || []);
        this.authorOpen = false;
        this.channelOpen = false;
        this.statusOpen = false;
        this.keywordOpen = false;
        this.keywordInfoOpen = false;
        this.channelModalOpen = false;
        this.cancelDeleteList();
        this.formOpen = true;
        this.$nextTick(() => setTimeout(() => this.initEditor(), 120));
    },

    parseKeywords(value) {
        return String(value || '')
            .split(',')
            .map((item) => item.trim())
            .filter(Boolean);
    },

    toggleKeyword(name) {
        this.selectedKeywords = this.selectedKeywords.includes(name)
            ? this.selectedKeywords.filter((item) => item !== name)
            : [...this.selectedKeywords, name];
    },

    toggleKeywordDropdown() {
        this.keywordOpen = !this.keywordOpen;
        if (!this.keywordOpen) return;
        this.keywordInfoOpen = false;
        this.$nextTick(() => {
            const form = this.$refs.articleForm;
            const field = this.$refs.keywordDropdown;
            if (!form || !field) return;
            const top = field.getBoundingClientRect().top - form.getBoundingClientRect().top + form.scrollTop - 12;
            form.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        });
    },

    removeKeyword(name) {
        this.selectedKeywords = this.selectedKeywords.filter((item) => item !== name);
    },

    keywordInput() {
        return this.selectedKeywords.join(', ');
    },

    openKeywordModal() {
        this.keywordOpen = false;
        this.keywordModalOpen = true;
        this.$nextTick(() => this.$refs.newKeyword?.focus());
    },

    openChannelModal() {
        this.channelOpen = false;
        this.channelName = '';
        this.channelError = '';
        this.channelModalOpen = true;
        this.$nextTick(() => this.$refs.newChannel?.focus());
    },

    toggleKeywordInfo() {
        this.keywordInfoOpen = !this.keywordInfoOpen;
    },

    async addChannel() {
        const name = (this.channelName || '').trim();
        if (!name || this.channelSaving) return;
        this.channelSaving = true;
        this.channelError = '';
        try {
            const response = await fetch(this.channelAction, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ name }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                this.channelError = payload.errors?.name?.[0] || payload.message || 'Kategori gagal disimpan.';
                return;
            }
            this.channels = [...this.channels, {
                id: String(payload.id),
                name: payload.name,
                slug: payload.slug,
                is_default: false,
            }].sort((a, b) => a.name.localeCompare(b.name));
            this.form.channel_id = String(payload.id);
            this.channelName = '';
            this.channelModalOpen = false;
            window.adminNotify({
                type: 'created',
                area: 'Kategori',
                title: 'Kategori ditambahkan',
                message: `"${payload.name}" langsung dipilih dan tampil di navbar publik.`,
            });
        } catch (error) {
            this.channelError = 'Tidak dapat menghubungi server.';
        } finally {
            this.channelSaving = false;
        }
    },

    askDeleteChannel(channel) {
        if (channel.is_default) return;
        this.channelOpen = false;
        this.pendingDelete = {
            type: 'channel',
            item: channel,
            name: channel.name,
            message: `Artikel di kategori "${channel.name}" akan dipindahkan ke kategori default.`,
            error: '',
        };
        this.confirmDeleteOpen = true;
    },

    async deleteChannel(channel) {
        try {
            const response = await fetch(`${this.channelBaseAction}/${channel.id}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                this.setDeleteError(payload.message || 'Kategori gagal dihapus.');
                return false;
            }
            this.channels = this.channels.filter((item) => String(item.id) !== String(channel.id));
            if (String(this.form.channel_id) === String(channel.id)) {
                this.form.channel_id = String(payload.fallback_id || this.channels[0]?.id || '');
            }
            if (String(this.filterChannel) === String(channel.id)) this.filterChannel = '';
            if (String(this.firstChannel) === String(channel.id)) this.firstChannel = String(this.channels[0]?.id || '');
            window.adminNotify({
                type: 'deleted',
                area: 'Kategori',
                title: 'Kategori dihapus',
                message: `"${channel.name}" sudah dihapus. Artikel terkait dipindahkan ke kategori default.`,
            });
            return true;
        } catch (error) {
            this.setDeleteError('Tidak dapat menghubungi server.');
            return false;
        }
    },

    closeDropdowns() {
        this.filterChannelOpen = false;
        this.filterStatusOpen = false;
        this.authorOpen = false;
        this.channelOpen = false;
        this.statusOpen = false;
        this.keywordOpen = false;
        this.keywordInfoOpen = false;
    },

    async addKeyword() {
        const name = this.keywordName.trim();
        if (!name || this.keywordSaving) return;
        this.keywordSaving = true;
        this.keywordError = '';
        try {
            const response = await fetch(this.keywordAction, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ name }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                this.keywordError = payload.errors?.name?.[0] || 'Kata kunci gagal disimpan.';
                return;
            }
            if (!this.tags.some((tag) => tag.name.toLowerCase() === payload.name.toLowerCase())) {
                this.tags = [...this.tags, payload].sort((a, b) => a.name.localeCompare(b.name));
            }
            if (!this.selectedKeywords.includes(payload.name)) {
                this.selectedKeywords = [...this.selectedKeywords, payload.name];
            }
            this.keywordName = '';
            this.keywordModalOpen = false;
            window.adminNotify({
                type: 'created',
                area: 'Kata kunci',
                title: 'Kata kunci ditambahkan',
                message: `"${payload.name}" langsung dipilih untuk artikel ini.`,
            });
        } catch (error) {
            this.keywordError = 'Tidak dapat menghubungi server.';
        } finally {
            this.keywordSaving = false;
        }
    },

    askDeleteKeyword(tag) {
        this.keywordOpen = false;
        this.keywordInfoOpen = false;
        this.pendingDelete = {
            type: 'keyword',
            item: tag,
            name: tag.name,
            message: `Kata kunci "${tag.name}" akan dihapus dari daftar dan dari artikel yang menggunakannya.`,
            error: '',
        };
        this.confirmDeleteOpen = true;
    },

    async deleteKeyword(tag) {
        try {
            const response = await fetch(`${this.keywordAction}/${tag.id}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                this.setDeleteError(payload.message || 'Kata kunci gagal dihapus.');
                return false;
            }
            this.tags = this.tags.filter((item) => String(item.id) !== String(tag.id));
            this.removeKeyword(tag.name);
            window.adminNotify({
                type: 'deleted',
                area: 'Kata kunci',
                title: 'Kata kunci dihapus',
                message: `"${tag.name}" sudah dihapus dari daftar kata kunci.`,
            });
            return true;
        } catch (error) {
            this.setDeleteError('Tidak dapat menghubungi server.');
            return false;
        }
    },

    setDeleteError(message) {
        if (this.pendingDelete) this.pendingDelete.error = message;
        else this.channelError = message;
    },

    async confirmDeleteList() {
        const pending = this.pendingDelete;
        if (!pending || this.deletingList) return;
        this.deletingList = true;
        try {
            const done = pending.type === 'keyword'
                ? await this.deleteKeyword(pending.item)
                : await this.deleteChannel(pending.item);
            if (done) this.cancelDeleteList();
        } finally {
            this.deletingList = false;
        }
    },

    cancelDeleteList() {
        this.confirmDeleteOpen = false;
        this.pendingDelete = null;
    },

    resetMedia(existing = []) {
        clearTimeout(this.mediaUploadTimer);
        this.releaseMediaPreviews();
        const images = (Array.isArray(existing) ? existing : []).filter((item) => item.type !== 'video');
        this.mediaItems = images.map((item, index) => ({
            key: `existing-${item.id || index}`,
            id: item.id || null,
            url: item.url || '',
            name: item.original_name || item.name || `Foto ${index + 1}`,
            caption: item.caption || '',
            is_cover: !!item.is_cover || (index === 0 && !images.some((entry) => entry.is_cover)),
            file: null,
        }));
        this.dragActive = false;
        this.syncMediaInput();
    },

    releaseMediaPreviews() {
        this.mediaItems.forEach((item) => {
            if (item.file && item.url && item.url.startsWith('blob:')) URL.revokeObjectURL(item.url);
        });
    },

    addFiles(files, zone = null) {
        const incoming = [...(files || [])].filter((file) => file instanceof File);
        if (!incoming.length) return;
        const room = Math.max(0, 20 - this.mediaItems.length);
        if (!room) {
            window.alert('Maksimal 20 file per artikel.');
            return;
        }
        const valid = incoming.filter((file) => ['image/jpeg', 'image/png', 'image/webp'].includes(file.type));
        if (valid.length !== incoming.length) {
            window.alert('Hanya foto JPG, PNG, dan WebP yang didukung. Video dikelola di menu Video.');
        }
        const host = zone || this.$refs.mediaInput?.closest('.dropzone');
        window.kronikaUpload.begin(host, 'Menyiapkan pratinjau...');
        clearTimeout(this.mediaUploadTimer);
        valid.slice(0, room).forEach((file) => {
            this.mediaItems.push({
                key: `new-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
                id: null,
                url: '',
                name: file.name,
                caption: '',
                is_cover: this.mediaItems.length === 0,
                file,
                pending: true,
            });
        });
        this.syncMediaInput();
        this.mediaUploadTimer = setTimeout(() => {
            window.kronikaUpload.finish(host, 'Selesai');
            this.revealPendingMedia();
        }, 900);
    },

    revealPendingMedia() {
        let changed = false;
        this.mediaItems.forEach((item) => {
            if (item.pending && item.file && !item.url) {
                item.url = URL.createObjectURL(item.file);
                item.pending = false;
                changed = true;
            }
        });
        if (changed) this.syncMediaInput();
    },

    fileSelected(event) {
        this.addFiles(event.target.files, event.target.closest('.dropzone'));
    },

    fileDropped(event) {
        this.dragActive = false;
        this.addFiles(event.dataTransfer?.files, this.$refs.mediaInput?.closest('.dropzone'));
    },

    setCover(item) {
        this.mediaItems.forEach((entry) => { entry.is_cover = entry === item; });
        this.syncMediaInput();
    },

    removeMedia(item) {
        this.mediaItems = this.mediaItems.filter((entry) => entry !== item);
        if (item.file && item.url?.startsWith('blob:')) URL.revokeObjectURL(item.url);
        if (!this.mediaItems.some((entry) => entry.is_cover) && this.mediaItems[0]) {
            this.mediaItems[0].is_cover = true;
        }
        this.syncMediaInput();
    },

    moveMedia(item, delta) {
        const from = this.mediaItems.indexOf(item);
        const to = from + delta;
        if (from < 0 || to < 0 || to >= this.mediaItems.length) return;
        this.mediaItems.splice(from, 1);
        this.mediaItems.splice(to, 0, item);
        this.syncMediaInput();
    },

    coverCaption() {
        return this.mediaItems.find((item) => item.is_cover)?.caption || '';
    },

    syncMediaInput() {
        const items = this.mediaItems.map((item, index) => ({
            key: item.key,
            id: item.id,
            caption: item.caption || '',
            is_cover: !!item.is_cover,
            sort_order: index,
        }));
        const payload = JSON.stringify({
            existing: items.filter((item) => item.id),
            new: items.filter((item) => !item.id),
        });
        const payloadInput = this.$refs.mediaPayload;
        if (payloadInput) payloadInput.value = payload;
        if (this.mediaItems.some((item) => item.is_cover)) {
            this.form.image_caption = this.coverCaption();
        }

        const input = this.$refs.mediaInput;
        if (!input || typeof DataTransfer === 'undefined') return;
        const transfer = new DataTransfer();
        this.mediaItems.forEach((item) => {
            if (item.file) transfer.items.add(item.file);
        });
        input.files = transfer.files;
    },

    statusAllowed(value) {
        return this.statuses.some((status) => status.value === value);
    },

    statusMeta() {
        return this.statuses.find((status) => status.value === this.form.status) || null;
    },

    submitLabel() {
        return this.statusMeta()?.action || (this.editing ? 'Simpan Perubahan' : 'Simpan Draf');
    },

    statusHint() {
        return this.statusMeta()?.hint || 'Status artikel akan tetap seperti semula.';
    },

    currentAuthor() {
        return this.authors.find((author) => String(author.id) === String(this.form.author_id)) || null;
    },

    currentChannel() {
        return this.channels.find((channel) => String(channel.id) === String(this.form.channel_id)) || null;
    },

    currentStatus() {
        return this.statuses.find((status) => status.value === this.form.status) || null;
    },

    currentFilterChannel() {
        if (!this.filterChannel) return 'Semua kategori';
        return this.channels.find((channel) => String(channel.id) === String(this.filterChannel))?.name || 'Semua kategori';
    },

    currentFilterStatus() {
        if (!this.filterStatus) return 'Semua status';
        return this.statuses.find((status) => status.value === this.filterStatus)?.label
            || this.filterStatus.charAt(0).toUpperCase() + this.filterStatus.slice(1);
    },

    chooseFilter(kind, value) {
        this.filterChannelOpen = false;
        this.filterStatusOpen = false;
        if (kind === 'channel') this.filterChannel = String(value || '');
        else if (kind === 'status') this.filterStatus = String(value || '');
        this.$nextTick(() => this.$refs.filterForm?.submit());
    },

    filterLabel(kind) {
        if (kind === 'channel') return this.currentFilterChannel();
        if (kind === 'status') return this.currentFilterStatus();
        return 'Semua';
    },

    initEditor() {
        window.initKronikaEditor({
            element: this.$refs.bodyEditor,
            getCode: () => this.form.body,
            setCode: (value) => { this.form.body = value; },
        });
    },

    initTranslationEditor(locale) {
        const element = this.$refs[`translationBody${locale.toUpperCase()}`];
        if (!element || !this.form.translations?.[locale]) return;
        window.initKronikaEditor({
            element,
            compact: true,
            getCode: () => this.form.translations[locale].body,
            setCode: (value) => { this.form.translations[locale].body = value; },
        });
    },

    syncEditor() {
        const body = window.syncKronikaEditor(this.$refs.bodyEditor);
        if (body !== null) this.form.body = body;
        ['en', 'zh'].forEach((locale) => {
            const element = this.$refs[`translationBody${locale.toUpperCase()}`];
            const code = window.syncKronikaEditor(element);
            if (code !== null) this.form.translations[locale].body = code;
        });
    },

    openLinkModal() {
        const selection = String(window.getSelection() || '');
        this.linkForm = { text: selection, url: 'https://' };
        this.linkModalOpen = true;
        this.$nextTick(() => this.$refs.linkText?.focus());
    },

    saveLink() {
        const url = (this.linkForm.url || '').trim();
        if (!url) return;
        const text = (this.linkForm.text || '').trim() || url;
        const sn = window.__kronikaSN;
        if (sn?.context) {
            sn.context.invoke('editor.restoreRange');
            sn.context.invoke('editor.createLink', { text, url, isNewWindow: true });
        } else {
            const editor = this.$refs.bodyEditor;
            if (editor) $(editor).summernote('createLink', { text, url, isNewWindow: true });
        }
        window.__kronikaSN = null;
        this.linkModalOpen = false;
    },

    openImageModal() {
        clearTimeout(this.imageUploadTimer);
        this.imageForm = { url: '', alt: '' };
        this.imageDragActive = false;
        this.imageUploading = false;
        this.imageUploadError = '';
        this.imageUploadName = '';
        this.imagePendingUrl = '';
        this.imageModalOpen = true;
        this.$nextTick(() => this.$refs.imageUrl?.focus());
    },

    imageSelected(event) {
        const input = event.target;
        this.uploadEditorImage(input?.files?.[0], input?.closest('.dropzone'));
        if (input) input.value = '';
    },

    imageDropped(event) {
        this.imageDragActive = false;
        this.uploadEditorImage(event.dataTransfer?.files?.[0], this.$refs.imageFile?.closest('.dropzone'));
    },

    async uploadEditorImage(file, zone) {
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            this.imageUploadError = 'Hanya file gambar yang didukung (JPG, PNG, WebP, GIF).';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            this.imageUploadError = 'Ukuran gambar maksimal 5 MB.';
            return;
        }
        clearTimeout(this.imageUploadTimer);
        this.imageUploadError = '';
        this.imageUploading = true;
        this.imageUploadName = file.name;
        // URL kosong saat upload berjalan => pratinjau belum ditampilkan.
        this.imageForm.url = '';
        this.imagePendingUrl = '';
        this.imageUploadStartedAt = Date.now();
        window.kronikaUpload.begin(zone, 'Mengunggah gambar...');
        try {
            const body = new FormData();
            body.append('file', file);
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const response = await fetch(this.imageUploadAction, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
                body,
                credentials: 'same-origin',
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.message || 'Gagal mengunggah gambar.');
            if (!this.imageForm.alt) this.imageForm.alt = data.name || file.name;
            this.imagePendingUrl = data.url;
            const elapsed = Date.now() - this.imageUploadStartedAt;
            this.imageUploadTimer = setTimeout(() => {
                window.kronikaUpload.finish(zone, 'Selesai');
                this.revealEditorImage();
            }, Math.max(0, 650 - elapsed));
        } catch (error) {
            window.kronikaUpload.fail(zone, 'Gagal mengunggah');
            this.imageUploadError = error.message || 'Gagal mengunggah gambar.';
            this.imagePendingUrl = '';
            this.imageUploading = false;
        }
    },

    revealEditorImage() {
        if (!this.imagePendingUrl || this.imageUploadError) {
            this.imageUploading = false;
            return;
        }
        this.imageForm.url = this.imagePendingUrl;
        this.imagePendingUrl = '';
        this.imageUploadName = '';
        this.imageUploading = false;
    },

    saveImage() {
        const url = (this.imageForm.url || '').trim();
        if (!url) return;
        const alt = (this.imageForm.alt || '').trim();
        const sn = window.__kronikaSN;
        if (sn?.context) {
            sn.context.invoke('editor.restoreRange');
            sn.context.invoke('editor.insertImage', url, alt);
        } else {
            const editor = this.$refs.bodyEditor;
            if (editor) $(editor).summernote('insertImage', url, alt);
        }
        window.__kronikaSN = null;
        this.imageModalOpen = false;
    },

    submitForm() {
        if (!this.formOpen || this.confirmDeleteOpen || this.keywordModalOpen || this.channelModalOpen || this.linkModalOpen || this.imageModalOpen || this.deleteOpen) return;
        this.syncEditor();
        this.syncMediaInput();
        this.$refs.articleForm?.requestSubmit();
    },

    handleEscape() {
        if (this.confirmDeleteOpen) return void this.cancelDeleteList();
        if (this.linkModalOpen) return void (this.linkModalOpen = false);
        if (this.imageModalOpen) return void (this.imageModalOpen = false);
        if (this.keywordModalOpen) return void (this.keywordModalOpen = false);
        if (this.channelModalOpen) return void (this.channelModalOpen = false);
        if (this.filterChannelOpen || this.filterStatusOpen || this.authorOpen
            || this.channelOpen || this.statusOpen || this.keywordOpen || this.keywordInfoOpen) {
            return this.closeDropdowns();
        }
        if (this.formOpen) this.closeForm();
    },

    closeForm() {
        this.syncEditor();
        this.releaseMediaPreviews();
        this.youtubeUrl = '';
        this.youtubeTouched = false;
        this.youtubeError = '';
        this.formOpen = false;
        this.authorOpen = false;
        this.channelOpen = false;
        this.statusOpen = false;
        this.keywordOpen = false;
        this.keywordInfoOpen = false;
        this.linkModalOpen = false;
        this.imageModalOpen = false;
        this.keywordModalOpen = false;
        this.channelModalOpen = false;
        this.cancelDeleteList();
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    },
});

window.articleFormSelect = (initial = {}) => ({
    channels: initial.channels || [],
    authors: initial.authors || [],
    statuses: initial.statuses || [],
    canManageChannels: !!initial.canManageChannels,
    channelAction: initial.channelAction || '',
    channelBaseAction: initial.channelBaseAction || '',
    channelModalOpen: false,
    channelName: '',
    channelError: '',
    channelSaving: false,
    confirmDeleteOpen: false,
    pendingDelete: null,
    deletingList: false,
    channel_id: String(initial.channel_id || ''),
    author_id: String(initial.author_id || ''),
    status: initial.status || '',
    channelOpen: false,
    authorOpen: false,
    statusOpen: false,
    currentChannel() {
        return this.channels.find((channel) => String(channel.id) === String(this.channel_id)) || null;
    },
    currentAuthor() {
        return this.authors.find((author) => String(author.id) === String(this.author_id)) || null;
    },
    currentStatus() {
        return this.statuses.find((status) => status.value === this.status) || null;
    },
    chooseChannel(id) {
        this.channel_id = String(id);
        this.channelOpen = false;
    },
    chooseAuthor(id) {
        this.author_id = String(id);
        this.authorOpen = false;
    },
    chooseStatus(value) {
        this.status = value;
        this.statusOpen = false;
    },
    openChannelModal() {
        this.channelOpen = false;
        this.channelName = '';
        this.channelError = '';
        this.channelModalOpen = true;
        this.$nextTick(() => this.$refs.newChannel?.focus());
    },
    async addChannel() {
        const name = (this.channelName || '').trim();
        if (!name || this.channelSaving) return;
        this.channelSaving = true;
        this.channelError = '';
        try {
            const response = await fetch(this.channelAction, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ name }),
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                this.channelError = payload.errors?.name?.[0] || payload.message || 'Kategori gagal disimpan.';
                return;
            }
            this.channels = [...this.channels, {
                id: String(payload.id),
                name: payload.name,
                slug: payload.slug,
                is_default: false,
            }].sort((a, b) => a.name.localeCompare(b.name));
            this.channel_id = String(payload.id);
            this.channelName = '';
            this.channelModalOpen = false;
            window.adminNotify({
                type: 'created',
                area: 'Kategori',
                title: 'Kategori ditambahkan',
                message: `"${payload.name}" langsung dipilih dan tampil di navbar publik.`,
            });
        } catch (error) {
            this.channelError = 'Tidak dapat menghubungi server.';
        } finally {
            this.channelSaving = false;
        }
    },
    askDeleteChannel(channel) {
        if (channel.is_default) return;
        this.channelOpen = false;
        this.pendingDelete = {
            type: 'channel',
            item: channel,
            name: channel.name,
            message: `Artikel di kategori "${channel.name}" akan dipindahkan ke kategori default.`,
            error: '',
        };
        this.confirmDeleteOpen = true;
    },
    async deleteChannel(channel) {
        try {
            const response = await fetch(`${this.channelBaseAction}/${channel.id}`, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                if (this.pendingDelete) this.pendingDelete.error = payload.message || 'Kategori gagal dihapus.';
                return false;
            }
            this.channels = this.channels.filter((item) => String(item.id) !== String(channel.id));
            if (String(this.channel_id) === String(channel.id)) {
                this.channel_id = String(payload.fallback_id || this.channels[0]?.id || '');
            }
            window.adminNotify({
                type: 'deleted',
                area: 'Kategori',
                title: 'Kategori dihapus',
                message: `"${channel.name}" sudah dihapus. Artikel terkait dipindahkan ke kategori default.`,
            });
            return true;
        } catch (error) {
            if (this.pendingDelete) this.pendingDelete.error = 'Tidak dapat menghubungi server.';
            return false;
        }
    },
    async confirmDeleteList() {
        const pending = this.pendingDelete;
        if (!pending || this.deletingList) return;
        this.deletingList = true;
        try {
            if (await this.deleteChannel(pending.item)) this.cancelDeleteList();
        } finally {
            this.deletingList = false;
        }
    },
    cancelDeleteList() {
        this.confirmDeleteOpen = false;
        this.pendingDelete = null;
    },
    closeDropdowns() {
        this.channelOpen = false;
        this.authorOpen = false;
        this.statusOpen = false;
    },
    handleEscape() {
        if (this.confirmDeleteOpen) return void this.cancelDeleteList();
        if (this.channelModalOpen) return void (this.channelModalOpen = false);
        this.closeDropdowns();
    },
});

window.userManager = (initial = {}) => ({
    formOpen: false,
    deleteOpen: false,
    editing: false,
    deleteAction: '',
    deleteTitle: '',
    formAction: initial.storeAction || '',
    storeAction: initial.storeAction || '',
    baseAction: initial.baseAction || '',
    form: { name: '', email: '', role: 'author', account_type: 'internal', organization_name: '', is_active: true },
    roles: initial.roles || [],
    accountTypes: initial.accountTypes || [],
    roleOpen: false,
    accountTypeOpen: false,
    historyLoading: false,
    historyError: '',
    historyStats: {},
    loginHistory: [],
    activityHistory: [],
    avatarPreview: null,
    avatarName: '',
    avatarActive: false,
    openCreate() {
        this.editing = false;
        this.formAction = this.storeAction;
        this.form = { name: '', email: '', role: 'author', account_type: 'internal', organization_name: '', is_active: true };
        this.roleOpen = false;
        this.accountTypeOpen = false;
        this.clearAvatar();
        this.formOpen = true;
        this.$nextTick(() => {
            if (this.$refs.userPassword) this.$refs.userPassword.value = '';
            this.$refs.userName?.focus();
        });
    },
    openEdit(user) {
        this.editing = true;
        this.formAction = `${this.baseAction}/${user.id}`;
        this.form = {
            name: user.name,
            email: user.email,
            role: user.role,
            account_type: user.account_type || 'internal',
            organization_name: user.organization_name || '',
            is_active: !!user.is_active,
        };
        this.roleOpen = false;
        this.accountTypeOpen = false;
        this.clearAvatar();
        this.avatarPreview = user.avatar_url || null;
        this.historyStats = {};
        this.loginHistory = [];
        this.activityHistory = [];
        this.historyError = '';
        this.formOpen = true;
        this.loadHistory(user.id);
        this.$nextTick(() => {
            if (this.$refs.userPassword) this.$refs.userPassword.value = '';
            this.$refs.userName?.focus();
        });
    },
    async loadHistory(id) {
        this.historyLoading = true;
        this.historyError = '';
        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch(`${this.baseAction}/${id}`, {
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
            });
            if (!response.ok) throw new Error('Riwayat tidak dapat dimuat.');
            const data = await response.json();
            this.historyStats = data.history_stats || {};
            this.loginHistory = data.login_history || [];
            this.activityHistory = data.activity_history || [];
        } catch (error) {
            this.historyError = 'Riwayat tidak dapat dimuat.';
        } finally {
            this.historyLoading = false;
        }
    },
    chooseAccountType(type) {
        this.form.account_type = type;
        if (type === 'external') {
            this.form.role = 'editor';
        }
        this.accountTypeOpen = false;
        this.roleOpen = false;
    },
    currentAccountType() {
        return this.accountTypes.find((type) => type.value === this.form.account_type) || null;
    },
    currentRole() {
        return this.roles.find((role) => role.value === this.form.role) || null;
    },
    selectAvatar(file) {
        if (!file || !file.type.startsWith('image/')) return;
        if (this.avatarPreview?.startsWith('blob:')) URL.revokeObjectURL(this.avatarPreview);
        this.avatarName = file.name;
        this.avatarPreview = URL.createObjectURL(file);
        this.avatarActive = false;
    },
    avatarSelected(event) {
        this.selectAvatar(event.target.files?.[0]);
        event.target.value = '';
    },
    avatarDropped(event) {
        this.avatarActive = false;
        this.selectAvatar(event.dataTransfer?.files?.[0]);
    },
    clearAvatar() {
        if (this.avatarPreview?.startsWith('blob:')) URL.revokeObjectURL(this.avatarPreview);
        this.avatarPreview = null;
        this.avatarName = '';
        this.avatarActive = false;
        if (this.$refs.avatarInput) this.$refs.avatarInput.value = '';
    },
    closeDropdowns() {
        this.roleOpen = false;
        this.accountTypeOpen = false;
    },
    submitForm() {
        if (this.formOpen) this.$refs.userForm?.requestSubmit();
    },
    handleEscape() {
        if (this.roleOpen) return void (this.roleOpen = false);
        if (this.formOpen) this.closeForm();
        else if (this.deleteOpen) this.deleteOpen = false;
    },
    closeForm() {
        this.formOpen = false;
        this.roleOpen = false;
        this.clearAvatar();
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    },
});

window.breakingNewsManager = (initial = {}) => ({
    storeAction: initial.storeAction || '',
    baseAction: initial.baseAction || '',
    clearAction: initial.clearAction || '',
    nextOrder: Number(initial.nextOrder) || 1,
    items: initial.items || [],
    filterSort: initial.filterSort || 'order',
    filterSortOpen: false,
    sortOptions: initial.sortOptions || [],
    modalOpen: false,
    editing: false,
    formAction: initial.storeAction || '',
    form: {
        title: '', url: '', order: 1,
        translations: {
            en: { title: '', is_ready: false },
            zh: { title: '', is_ready: false },
        },
    },
    deleteOpen: false,
    deleteAction: '',
    deleteHeading: 'Hapus Breaking News?',
    deleteTitle: '',
    deleteLabel: 'Hapus',

    openCreate() {
        this.editing = false;
        this.formAction = this.storeAction;
        this.form = {
            title: '', url: '', order: Number(this.nextOrder),
            translations: {
                en: { title: '', is_ready: false },
                zh: { title: '', is_ready: false },
            },
        };
        this.modalOpen = true;
        this.$nextTick(() => this.$refs.titleInput?.focus());
    },

    openItem(id) {
        const item = this.items.find((entry) => Number(entry.id) === Number(id));
        if (! item) return;
        this.editing = true;
        this.formAction = this.baseAction + '/' + item.id;
        this.form = {
            title: item.title || '',
            url: item.url || '',
            order: Number(item.order || 1),
            translations: Object.fromEntries(['en', 'zh'].map((locale) => [
                locale,
                {
                    title: String(item.translations?.[locale]?.title ?? ''),
                    is_ready: !!item.translations?.[locale]?.is_ready,
                },
            ])),
        };
        this.modalOpen = true;
        this.$nextTick(() => this.$refs.titleInput?.focus());
    },

    copyTranslation(locale) {
        const element = this.$refs[`translationTitle${locale.toUpperCase()}`];
        window.setKronikaTranslation(element, this.form.title || '');
    },

    closeModal() {
        this.modalOpen = false;
        this.editing = false;
        this.formAction = this.storeAction;
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    },

    askDelete(action, title) {
        this.modalOpen = false;
        this.deleteAction = action;
        this.deleteHeading = 'Hapus Breaking News?';
        this.deleteTitle = title;
        this.deleteLabel = 'Hapus';
        this.deleteOpen = true;
    },

    askClear() {
        this.modalOpen = false;
        this.deleteAction = this.clearAction;
        this.deleteHeading = 'Kosongkan seluruh Breaking News?';
        this.deleteTitle = 'Semua item akan dikeluarkan dari antrean beranda.';
        this.deleteLabel = 'Kosongkan';
        this.deleteOpen = true;
    },

    closeDelete() {
        this.deleteOpen = false;
        this.deleteAction = '';
        this.deleteTitle = '';
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    },

    submitForm() {
        if (this.deleteOpen) return;
        if (this.modalOpen) this.$refs.breakingForm?.requestSubmit();
    },

    closeDropdowns() {
        this.filterSortOpen = false;
    },

    chooseFilter(kind, value) {
        this.closeDropdowns();
        if (kind === 'sort') this.filterSort = String(value || 'order');
        this.$nextTick(() => this.$refs.filterForm?.submit());
    },

    filterLabel(kind) {
        if (kind === 'sort') {
            return this.sortOptions.find((option) => option.value === this.filterSort)?.label || 'Urutan tayang';
        }
        return 'Semua';
    },

    handleEscape() {
        if (this.deleteOpen) return void this.closeDelete();
        if (this.filterSortOpen) return this.closeDropdowns();
        if (this.modalOpen) this.closeModal();
    },
});

Alpine.start();
