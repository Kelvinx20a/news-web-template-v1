import './bootstrap';
import Alpine from 'alpinejs';
window.Alpine = Alpine;
window.publicLayout = () => ({
    moreOpen: false,
    init() {},
});

// Homepage breaking news: satu artikel tampil selama 5 detik, lalu berganti.
window.breakingTicker = (items = []) => ({
    items: Array.isArray(items) ? items : [],
    index: 0,
    paused: false,
    hover: false,
    timer: null,
    get count() {
        return this.items.length;
    },
    get current() {
        return this.items[this.index] || {};
    },
    init() {
        this.restart();
    },
    destroy() {
        if (this.timer) clearInterval(this.timer);
        this.timer = null;
    },
    restart() {
        this.destroy();
        if (this.count < 2 || this.paused || this.hover) return;
        this.timer = setInterval(() => this.next(), 5000);
    },
    next() {
        if (this.count < 2) return;
        this.index = (this.index + 1) % this.count;
        this.restart();
    },
    toggle() {
        this.paused = !this.paused;
        this.restart();
    },
    hold(value) {
        this.hover = value;
        this.restart();
    },
});

// Cooldown counter shown on the dedicated login page after too many failures.
window.loginTimer = (seconds = 0) => ({
    seconds: Math.max(0, Number(seconds) || 0),
    timer: null,
    get label() {
        if (this.seconds >= 60) return `${Math.ceil(this.seconds / 60)} menit`;
        return `${this.seconds} detik`;
    },
    init() {
        if (!this.seconds) return;
        this.timer = setInterval(() => {
            this.seconds = Math.max(0, this.seconds - 1);
            if (!this.seconds) clearInterval(this.timer);
        }, 1000);
    },
});

// Halaman login mandiri: toggle kata sandi + state tombol saat mengirim.
window.loginForm = () => ({
    showPassword: false,
    submitting: false,
    submit() {
        if (this.submitting || !this.$refs.form?.reportValidity()) return;
        this.submitting = true;
        this.$refs.form.submit();
    },
});

window.articleGallery = (slides = [], options = {}) => ({
    active: 0,
    slides: Array.isArray(slides) ? slides : [],
    autoplay: options.autoplay !== false && (Array.isArray(slides) ? slides.length : slides) > 1,
    lightboxOpen: false,
    touchStartX: 0,
    timer: null,
    get count() {
        return this.slides.length;
    },
    init() {
        this.restart();
    },
    destroy() {
        if (this.timer) clearInterval(this.timer);
        this.timer = null;
    },
    restart() {
        this.destroy();
        if (!this.autoplay || this.count < 2 || this.lightboxOpen) return;
        this.timer = setInterval(() => this.next(), Math.max(2000, Number(options.interval) || 5000));
    },
    go(index) {
        if (!this.count) return;
        this.active = ((index % this.count) + this.count) % this.count;
        this.restart();
    },
    next() {
        this.go(this.active + 1);
    },
    prev() {
        this.go(this.active - 1);
    },
    toggleAutoplay() {
        this.autoplay = !this.autoplay;
        this.restart();
    },
    openLightbox(index = this.active) {
        if (!this.count) return;
        this.go(index);
        this.lightboxOpen = true;
        this.restart();
    },
    closeLightbox() {
        this.lightboxOpen = false;
        this.restart();
    },
    touchStart(event) {
        this.touchStartX = event.touches?.[0]?.clientX || 0;
    },
    touchEnd(event) {
        const endX = event.changedTouches?.[0]?.clientX || 0;
        const delta = endX - this.touchStartX;
        if (Math.abs(delta) < 40) return;
        if (delta > 0) this.prev();
        else this.next();
    },
});

window.articleShare = (config = {}) => ({
    url: config.url || window.location.href,
    text: config.text || document.title,
    copied: false,
    resetTimer: null,
    get message() {
        return `${this.text} — ${this.url}`;
    },
    get whatsapp() {
        return `https://wa.me/?text=${encodeURIComponent(this.message)}`;
    },
    get twitter() {
        return `https://twitter.com/intent/tweet?text=${encodeURIComponent(this.text)}&url=${encodeURIComponent(this.url)}`;
    },
    get facebook() {
        return `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(this.url)}`;
    },
    async copy() {
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(this.url);
            } else {
                const input = document.createElement('textarea');
                input.value = this.url;
                input.setAttribute('readonly', '');
                input.style.position = 'fixed';
                input.style.opacity = '0';
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                input.remove();
            }
            this.copied = true;
            if (this.resetTimer) clearTimeout(this.resetTimer);
            this.resetTimer = setTimeout(() => { this.copied = false; }, 2400);
        } catch (error) {
            window.prompt('Salin tautan artikel:', this.url);
        }
    },
});
Alpine.start();
