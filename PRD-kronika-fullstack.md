# PRD Fullstack: Portal Berita KRONIKA

Versi: 2.0 (menggantikan `PRD-kronika-frontend.md`)
Pembaca dokumen: AI coding agent
Prioritas jika ada konflik: **PRD ini** > referensi Stitch > asumsi agent.

Cakupan: situs publik (frontend), akun pembaca, panel redaksi (admin kustom Blade + Tailwind), database MySQL/MariaDB.

---

## 0. Cara kerja agent (baca dulu)

1. Kerjakan **per fase** (bagian 21), berurutan. Setiap fase punya "Selesai jika" yang harus terpenuhi sebelum lanjut.
2. Dilarang menambah fitur, halaman, atau package di luar dokumen ini.
3. Hal ambigu: pilih opsi paling sederhana yang konsisten dengan PRD, lalu catat satu baris di `docs/ASSUMPTIONS.md` (keputusan dan alasan).
4. Commit per fase dengan pesan jelas (contoh: `feat(admin): alur editorial artikel`).
5. Referensi visual: HTML ekspor Stitch di `docs/stitch/` (`beranda.html`, `artikel.html`, `indeks-kanal.html`, `pencarian.html`). Pakai sebagai acuan tata letak dan isi, **bukan untuk disalin**. Kode Stitch memakai Tailwind v3 via CDN dan token tidak konsisten, jadi tulis ulang sesuai PRD ini.
6. Semua teks antarmuka berbahasa **Indonesia**. Nama kode (kelas, variabel, tabel, kolom) berbahasa Inggris, kecuali yang ditulis eksplisit Indonesia di dokumen ini (URL, label).
7. Untuk package pihak ketiga: setelah `composer require` atau `npm install`, **baca dokumentasi versi yang terpasang** sebelum memakai API-nya. Jangan menulis API dari ingatan.

---

## 1. Ringkasan

KRONIKA adalah portal berita bergaya editorial koran modern (serif hitam, garis tegas, satu aksen merah) dengan CMS internal.

**Tujuan**
- Situs publik cepat, rapi, dan nyaman dibaca di ponsel.
- Tim redaksi dapat menulis, meninjau, menjadwalkan, dan menerbitkan artikel lewat panel admin.
- Pembaca dapat mendaftar, masuk, dan menyimpan artikel.
- Satu sumber token desain, satu set komponen Blade.

**Dikerjakan:** situs publik, auth, akun pembaca (profil, simpanan), panel admin (artikel, media, kanal, tag, penulis, halaman, pengguna, pengaturan, dashboard), pencarian, penghitung dibaca, caching ringan.

**Tidak dikerjakan:** lihat bagian 22.

---

## 2. Peran dan izin

Empat peran, disimpan di kolom `users.role`: `admin`, `editor`, `penulis`, `pembaca`.

| Kemampuan | Penulis | Editor | Admin | Pembaca |
|---|---|---|---|---|
| Masuk panel `/admin` | Ya | Ya | Ya | Tidak |
| Buat artikel (draf) | Ya | Ya | Ya | - |
| Edit artikel sendiri (status draf atau dikembalikan) | Ya | Ya | Ya | - |
| Edit artikel orang lain | Tidak | Ya | Ya | - |
| Kirim untuk ditinjau | Ya (milik sendiri) | Ya | Ya | - |
| Terbitkan, jadwalkan, batal terbit, arsipkan | Tidak | Ya | Ya | - |
| Atur label (Utama, Breaking, Pilihan Editor, Opini, Lensa) | Tidak | Ya | Ya | - |
| Hapus artikel (soft delete) | Draf milik sendiri | Selain yang terbit | Semua | - |
| Pulihkan dari sampah | Tidak | Tidak | Ya | - |
| Unggah dan edit media | Ya | Ya | Ya | - |
| Hapus media | Milik sendiri, belum terpakai | Belum terpakai | Belum terpakai | - |
| Kelola tag | Tambah saja (saat menulis) | Ya | Ya | - |
| Kelola penulis (profil) | Tidak | Ya | Ya | - |
| Kelola kanal dan sub-kanal | Tidak | Tidak | Ya | - |
| Kelola halaman statis | Tidak | Tidak | Ya | - |
| Kelola pengguna dan peran | Tidak | Tidak | Ya | - |
| Pengaturan situs | Tidak | Tidak | Ya | - |
| Simpan artikel, profil, ganti sandi | Ya | Ya | Ya | Ya |

Aturan tambahan:
- Redaksi **tidak bisa mendaftar sendiri**. Akun penulis, editor, dan admin dibuat admin (atau lewat `php artisan kronika:create-admin` untuk admin pertama).
- Pendaftaran publik hanya menghasilkan `pembaca`.
- Admin tidak boleh menonaktifkan, menghapus, atau menurunkan peran dirinya sendiri, dan sistem harus selalu menyisakan minimal satu admin aktif.
- Pengguna dengan `is_active = false` tidak bisa masuk dan sesi aktifnya diputus pada request berikutnya.
- Otorisasi memakai **Policy** (`ArticlePolicy`, `MediaPolicy`, `UserPolicy`, dan seterusnya) dan middleware `role:`. Setiap route admin wajib terlindungi. Pemeriksaan tidak boleh hanya di sisi tampilan.

---

## 3. Stack dan batasan teknis

| Item | Ketentuan |
|---|---|
| PHP | 8.2 (jangan pakai fitur 8.3+). Ekstensi: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `dom`, `intl` (jika ada). `memory_limit` minimal 256M |
| Laravel | 12 |
| Database | MySQL / MariaDB (InnoDB, `utf8mb4_unicode_ci`). Database: `kronika` |
| Template | Blade, komponen anonim |
| CSS | Tailwind CSS v4 lewat plugin Vite. **Tanpa `tailwind.config.js`**, token pakai `@theme` |
| JS | Alpine.js (publik dan admin). Editor teks: TipTap (hanya di bundel admin) |
| Font | Self-host: `@fontsource-variable/newsreader`, `@fontsource-variable/inter` |
| Ikon | SVG inline lewat `x-icon`. **Dilarang** font ikon |
| Auth | Fitur bawaan Laravel (`Auth`, `Password` broker, `RateLimiter`) dengan controller dan view buatan sendiri. **Tanpa** starter kit, Breeze, Jetstream, Fortify, atau Filament |
| Antrean | `QUEUE_CONNECTION=sync` (tanpa worker). Pemrosesan gambar sinkron |
| Sesi dan cache | Driver `database` |
| Email | `MAIL_MAILER=log` di lokal |

### Package yang diizinkan

| Package | Pemakaian |
|---|---|
| npm `alpinejs` | Interaksi |
| npm `@fontsource-variable/newsreader`, `@fontsource-variable/inter` | Font |
| npm `@tiptap/*` (core, starter-kit, link, image, placeholder, dan yang dibutuhkan) | Editor teks admin. Gunakan versi stabil terbaru dan cek extension apa yang sudah termasuk dalam StarterKit |
| composer `mews/purifier` | Sanitasi HTML (membungkus HTMLPurifier; tercatat kompatibel dengan Laravel 12) |
| composer `intervention/image-laravel` | Pemrosesan gambar dengan driver GD. Cek versi `intervention/image` yang ikut terpasang dan ikuti API versi itu |

Selain daftar ini: dilarang. Jika terpaksa butuh package lain, catat di `docs/ASSUMPTIONS.md` dan cari solusi tanpa package terlebih dulu.

---

## 4. Keputusan produk (final)

| Topik | Keputusan |
|---|---|
| Gaya kartu | Datar di semua halaman: tanpa bayangan, tanpa sudut bulat pada kartu |
| Container | Maksimum **1200px**, padding 16px (mobile) dan 24px (md ke atas) |
| Masthead | Dua varian: `home` (hingga 62px) dan `inner` (36px) |
| Header | **Tidak fixed**. Bilah navigasi `sticky`, logo kecil muncul saat masthead keluar layar |
| Teks minimum | **11px**, tanpa opasitas pada teks |
| "Terpopuler" | Nomor 1 berwarna aksen, nomor 2 sampai 5 abu-abu |
| Mobile | Mobile-first. Stitch tidak punya versi mobile, agent merancangnya |
| Dark mode | Token disiapkan sejak awal, tampilan dikerjakan di Fase 9 |
| Admin | Kustom Blade + Tailwind, memakai token yang sama, gaya datar |
| Penyimpanan isi artikel | **HTML tersanitasi** (bukan JSON blok) |
| Iklan | Placeholder saja, tanpa manajemen iklan di admin |

### `config/kronika.php`

```php
return [
    'name' => env('APP_NAME', 'KRONIKA'),
    'tagline' => 'Jurnalisme Terpercaya, Jernih, dan Mendalam',
    'features' => [
        'auth_buttons'       => true,   // tombol Masuk / menu akun
        'registration'       => true,   // pendaftaran pembaca
        'email_verification' => false,  // true = pembaca wajib verifikasi email
        'language_switcher'  => false,
        'hijri_date'         => false,
        'market_ticker'      => false,
        'dark_mode'          => false,  // true setelah Fase 9
    ],
    'ads' => ['enabled' => true],
    'data_source' => env('KRONIKA_DATA_SOURCE', 'dummy'), // 'dummy' sampai Fase 5, lalu 'database'
];
```

Fitur yang `false` dibungkus `@if(config('kronika.features.xxx'))` dan tidak boleh meninggalkan ruang kosong. Yang `false` pada tahap ini (bahasa, Hijriah, ticker) **tidak dibangun**, cukup sediakan titik pemasangannya.

---

## 5. Design tokens

Semua warna, font, dan ukuran teks **wajib lewat token**. Dilarang nilai hex atau `text-[..px]` langsung di Blade.

### 5.1 Warna

Nilai asli disimpan sebagai CSS variable di `:root` dan `.dark`, lalu dipetakan ke token Tailwind dengan `@theme inline`.

| Token | Light | Dark | Fungsi |
|---|---|---|---|
| `ink` | `#111111` | `#EDEDED` | Teks utama, garis tebal |
| `ink-soft` | `#555555` | `#A3A3A3` | Teks sekunder |
| `paper` | `#FFFFFF` | `#121212` | Latar kartu, header |
| `paper-alt` | `#F5F5F3` | `#1C1C1C` | Latar blok, slot iklan |
| `surface` | `#F9F9F9` | `#0D0D0D` | Latar halaman |
| `line` | `#E2E2DE` | `#2E2E2E` | Garis tipis |
| `accent` | `#C8102E` | `#FF5A6E` | Kicker, hover, aktif, error |
| `accent-soft` | `#FBEAED` | `#2A1216` | Highlight |
| `up` | `#059669` | `#34D399` | Sukses, naik |
| `down` | `#BB0027` | `#FF5A6E` | Turun |

### 5.2 Tipografi

Newsreader (serif) untuk judul dan isi artikel, Inter (sans) untuk UI. Fallback: `Georgia, serif` dan `system-ui, sans-serif`.

| Token | Ukuran / line-height | Berat | Pemakaian |
|---|---|---|---|
| `headline-hero` | 40/48 (mobile 28/34) | 700 serif | Judul hero, H1 |
| `headline-lg` | 28/36 | 600 serif | Judul blok besar |
| `headline-md` | 22/28 | 600 serif | Kartu sedang |
| `headline-sm` | 18/24 | 600 serif | Kartu kecil, daftar |
| `lead` | 22/32 (mobile 19/28) | 400 serif | Deck artikel |
| `article` | 20/34 (mobile 18/30) | 400 serif | Isi artikel |
| `deck` | 15/22 | 400 sans | Ringkasan kartu |
| `meta` | 12/16 | 400 sans | Meta, caption |
| `kicker` | 11/14, tracking 0.08em, kapital | 700 sans | Label kategori |
| `nav` | 14/20, tracking 0.02em, kapital | 600 sans | Menu |

Masthead: varian `home` `text-5xl` (mobile) sampai 62px (lg); varian `inner` 36px.

### 5.3 Bentuk dan spasi

- Skala spasi bawaan Tailwind. Tidak ada spacing kustom.
- Garis tebal 2px (`border-ink`) di atas judul blok, garis tipis 1px (`border-line`) sebagai pemisah.
- Radius: `rounded` (4px) untuk input, tombol, chip. `rounded-full` hanya untuk kontrol di utility bar dan avatar. Kartu dan gambar tanpa radius.
- Tanpa bayangan. Fokus: `outline` 2px warna `accent`, offset 2px, di semua elemen interaktif.

### 5.4 Skeleton `resources/css/app.css`

```css
@import "tailwindcss";
@import "@fontsource-variable/newsreader";
@import "@fontsource-variable/inter";

@custom-variant dark (&:where(.dark, .dark *));

:root {
  --ink:#111111; --ink-soft:#555555; --paper:#ffffff; --paper-alt:#f5f5f3;
  --surface:#f9f9f9; --line:#e2e2de; --accent:#c8102e; --accent-soft:#fbeaed;
  --up:#059669; --down:#bb0027;
}
.dark {
  --ink:#ededed; --ink-soft:#a3a3a3; --paper:#121212; --paper-alt:#1c1c1c;
  --surface:#0d0d0d; --line:#2e2e2e; --accent:#ff5a6e; --accent-soft:#2a1216;
  --up:#34d399; --down:#ff5a6e;
}

@theme inline {
  --color-ink: var(--ink);       --color-ink-soft: var(--ink-soft);
  --color-paper: var(--paper);   --color-paper-alt: var(--paper-alt);
  --color-surface: var(--surface); --color-line: var(--line);
  --color-accent: var(--accent); --color-accent-soft: var(--accent-soft);
  --color-up: var(--up);         --color-down: var(--down);
}

@theme {
  --font-serif: "Newsreader Variable", Georgia, serif;
  --font-sans: "Inter Variable", system-ui, sans-serif;

  --text-headline-hero: 2.5rem;   --text-headline-hero--line-height: 3rem;
  --text-headline-lg: 1.75rem;    --text-headline-lg--line-height: 2.25rem;
  --text-headline-md: 1.375rem;   --text-headline-md--line-height: 1.75rem;
  --text-headline-sm: 1.125rem;   --text-headline-sm--line-height: 1.5rem;
  --text-lead: 1.375rem;          --text-lead--line-height: 2rem;
  --text-article: 1.25rem;        --text-article--line-height: 2.125rem;
  --text-deck: 0.9375rem;         --text-deck--line-height: 1.375rem;
  --text-meta: 0.75rem;           --text-meta--line-height: 1rem;
  --text-kicker: 0.6875rem;       --text-kicker--line-height: 0.875rem;
  --text-nav: 0.875rem;           --text-nav--line-height: 1.25rem;
}
```

Sesuaikan sintaks dengan Tailwind v4 yang terpasang, tetapi **nama dan nilai token tidak boleh berubah**. Verifikasi utility `text-headline-md`, `bg-paper-alt`, `font-serif` benar-benar ter-generate.

Gaya isi artikel ditulis sekali sebagai kelas `.article-body` di CSS: drop cap pada `> p:first-of-type::first-letter`, `h2` dengan garis atas 2px, `h3`, tautan bergaris bawah, daftar, `blockquote` bergaya kutipan menonjol (garis kiri 4px `accent`, serif miring), `figure`/`figcaption`, dan `.factbox` ("Poin Utama": latar `paper-alt`, garis atas 2px `ink`, judul kicker `accent`).

---

## 6. Arsitektur kode

```
app/
  Data/                         # DTO (readonly class, PHP 8.2)
    Article.php Author.php Channel.php SubChannel.php Tag.php Image.php
    Contracts/NewsRepository.php
    DummyNewsRepository.php     # Fase 1-4, dihapus di Fase 5
    EloquentNewsRepository.php  # Fase 5
  Enums/ Role.php ArticleStatus.php
  Models/ User Author Channel SubChannel Article Tag Media Page Setting Bookmark ArticleRevision
  Policies/ ArticlePolicy MediaPolicy UserPolicy ChannelPolicy ...
  Http/
    Controllers/                # publik
      HomeController ChannelController ArticleController SearchController
      TagController AuthorController PageController BookmarkController
      Auth/ LoginController RegisterController PasswordResetController
      AccountController
    Controllers/Admin/
      DashboardController ArticleController ArticleWorkflowController MediaController
      ChannelController SubChannelController TagController AuthorController
      PageController UserController SettingController
    Middleware/ EnsureRole.php EnsureActive.php
    Requests/ ...               # FormRequest per form
  Services/
    ArticleBodyRenderer.php     # sisip iklan, lazy img, dsb.
    HtmlSanitizer.php           # bungkus mews/purifier
    MediaProcessor.php          # unggah, varian WebP
    ViewCounter.php
    ContentCache.php            # versi cache
  Support/ helpers.php          # highlight(), initials()
  Console/Commands/ CreateAdmin.php
config/kronika.php
database/ migrations/ seeders/ (+ seeders/data/*.php)
docs/ ASSUMPTIONS.md stitch/*.html
resources/
  css/app.css admin.css
  js/app.js admin.js admin/editor.js admin/media-picker.js
  views/
    layouts/app.blade.php admin.blade.php
    components/                 # publik (lihat bagian 9)
    components/admin/           # komponen admin (bagian 16)
    pages/ home article channel search tag author static account/* auth/*
    admin/ ...
    errors/404.blade.php
public/images/placeholder/      # 5 SVG netral beragam rasio
tests/Feature/ ...
```

### Vite
Dua entri: `resources/css/app.css` + `resources/js/app.js` (publik) dan `resources/css/admin.css` + `resources/js/admin.js` (admin, memuat TipTap). **Bundel publik tidak boleh memuat TipTap.** `admin.css` mengimpor token yang sama dari `app.css`.

### Lapisan data
Views publik **hanya** memakai DTO dari `NewsRepository`. Dua implementasi dipilih lewat `config('kronika.data_source')`. DTO dibuat dengan `fromModel()` pada implementasi Eloquent (eager load untuk mencegah N+1).

---

## 7. Model data (MySQL, InnoDB, utf8mb4)

Semua tabel punya `id` (bigint unsigned) dan `timestamps` kecuali dinyatakan lain. Foreign key memakai `constrained()`, perilaku hapus tertulis di kolom "Hapus".

### `users`
`name`, `email` (unik), `email_verified_at` nullable, `password`, `role` (enum `admin|editor|penulis|pembaca`, default `pembaca`), `is_active` bool default true, `must_change_password` bool default false, `last_login_at` nullable, `remember_token`.
Indeks: `role`.

### `authors` (profil byline, bisa penulis tamu)
`user_id` nullable unik (FK `users`, `nullOnDelete`), `name`, `slug` unik, `job_title` nullable (contoh: "Guru Besar Ilmu Komunikasi"), `bio` text nullable.
Aturan: saat admin membuat user berperan `penulis`/`editor`, otomatis dibuat profil `authors` terkait. Penulis tamu (tanpa akun) dibuat langsung oleh editor/admin.

### `channels`
`name`, `slug` unik, `description` text nullable, `sort_order` smallint default 0, `show_in_menu` bool default true, `is_active` bool default true.

### `sub_channels`
`channel_id` (FK `channels`, `cascadeOnDelete`), `name`, `slug`, `sort_order`. Unik `(channel_id, slug)`.

### `media`
`user_id` (FK `users`, `nullOnDelete`), `disk` (default `public`), `path_base` (string, awalan lokasi varian), `original_name`, `mime`, `size_bytes`, `width`, `height`, `variants` (json: `{thumb, medium, large}` berisi path dan lebar), `alt` nullable, `caption` nullable, `credit` nullable.

### `articles`
| Kolom | Tipe | Catatan |
|---|---|---|
| `channel_id` | FK `channels` | `restrictOnDelete` |
| `sub_channel_id` | FK nullable | `nullOnDelete` |
| `author_id` | FK `authors` | `restrictOnDelete` |
| `editor_id` | FK `users` nullable | `nullOnDelete` |
| `created_by` | FK `users` | `restrictOnDelete` |
| `title` | string(160) | |
| `slug` | string(190) unik | |
| `kicker` | string(60) nullable | Jika kosong tampilkan nama sub-kanal atau kanal |
| `deck` | string(300) nullable | |
| `excerpt` | string(300) nullable | Jika kosong diisi otomatis dari `body_text` |
| `body` | longtext | HTML **tersanitasi** |
| `body_text` | longtext | Teks polos untuk pencarian dan waktu baca |
| `read_minutes` | unsigned smallint | `ceil(kata / 200)`, minimal 1 |
| `featured_media_id` | FK `media` nullable | `nullOnDelete` |
| `image_caption` | string(200) nullable | |
| `image_credit` | string(100) nullable | |
| `status` | enum `draft|review|published|archived` | default `draft` |
| `published_at` | datetime nullable | |
| `updated_label_at` | datetime nullable | Penanda "Diperbarui" yang tampil ke publik |
| `review_note` | text nullable | Catatan editor saat mengembalikan ke penulis |
| `is_featured` | bool | Hero beranda |
| `is_breaking` | bool | Pita TERKINI |
| `is_editors_pick` | bool | Pilihan Editor |
| `is_opinion` | bool | Kolom opini |
| `show_in_lensa` | bool | Blok Lensa Kronika |
| `meta_title` | string(70) nullable | |
| `meta_description` | string(160) nullable | |
| `views_total` | unsigned int default 0 | |
| `deleted_at` | soft delete | |

Indeks: `(status, published_at)`, `(channel_id, status, published_at)`, `(author_id)`, `(is_featured, published_at)`. **FULLTEXT** pada `(title, excerpt, body_text)` hanya jika driver `mysql` atau `mariadb` (bungkus dengan pengecekan driver agar tes SQLite tetap jalan).

### `tags` dan `article_tag`
`tags`: `name`, `slug` unik. `article_tag`: `article_id` (cascade), `tag_id` (cascade), PK gabungan.

### `article_views_daily` (tanpa timestamps)
`article_id` (cascade), `date`, `views` unsigned int. PK `(article_id, date)`.

### `bookmarks` (tanpa `id`)
`user_id` (cascade), `article_id` (cascade), `created_at`. PK `(user_id, article_id)`.

### `pages` (halaman statis)
`slug` unik, `title`, `body` longtext (HTML tersanitasi), `is_published` bool default true.

### `settings`
`key` string unik, `value` text nullable. Kunci baku: `site_name`, `tagline`, `footer_description`, `address`, `contact_email`, `contact_phone`, `social_x`, `social_facebook`, `social_instagram`, `social_youtube`, `default_meta_description`.

### `article_revisions` (prioritas Should)
`article_id` (cascade), `user_id` nullable, `title`, `deck`, `body`, `created_at`. Simpan snapshot setiap kali artikel disimpan oleh editor/admin atau saat transisi status; pertahankan maksimum 20 terakhir per artikel.

### Tabel bawaan Laravel
`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs` (migrasi bawaan; `jobs` boleh dibiarkan).

### Aturan visibilitas publik
Artikel tampil di publik **hanya jika** `status = 'published' AND published_at <= now() AND deleted_at IS NULL`. Implementasikan sebagai scope `Article::published()` dan **pakai di semua query publik**. Penjadwalan tidak membutuhkan scheduler atau cron: artikel dengan `published_at` di masa depan otomatis tampil saat waktunya tiba. Di admin, artikel `published` dengan `published_at` di masa depan diberi label "Terjadwal".

---

## 8. Routing

### Publik

| URL | Nama | Keterangan |
|---|---|---|
| `GET /` | `home` | Beranda |
| `GET /kanal/{slug}` | `channel.show` | Query: `sub`, `urut` (`terkini`/`terpopuler`/`pilihan`), `page` |
| `GET /berita/{slug}` | `article.show` | Detail artikel |
| `GET /cari` | `search` | Query: `q`, `kanal`, `rentang` (`semua`/`24j`/`7h`/`30h`/`tahun`), `urut` (`relevan`/`terbaru`/`terlama`), `page` |
| `GET /tag/{slug}` | `tag.show` | Memakai ulang template kanal |
| `GET /penulis/{slug}` | `author.show` | Memakai ulang template kanal |
| `GET /halaman/{slug}` | `page.show` | Dari tabel `pages` |
| fallback | | 404 |

### Auth dan akun

| URL | Nama | Akses |
|---|---|---|
| `GET/POST /masuk` | `login` | Tamu |
| `GET/POST /daftar` | `register` | Tamu, jika fitur `registration` aktif |
| `POST /keluar` | `logout` | Masuk |
| `GET/POST /lupa-sandi` | `password.request` / `password.email` | Tamu |
| `GET/POST /atur-ulang-sandi/{token}` | `password.reset` / `password.update` | Tamu |
| `GET /akun` | `account` | Masuk. Edit nama dan email |
| `PUT /akun` | `account.update` | Masuk |
| `PUT /akun/sandi` | `account.password` | Masuk |
| `GET /akun/simpanan` | `account.bookmarks` | Masuk |
| `POST /berita/{slug}/simpan` | `bookmark.toggle` | Masuk. Mengembalikan JSON `{saved: bool}` (permintaan fetch) atau redirect back (tanpa JS) |

### Admin (prefix `/admin`, nama `admin.*`, middleware `auth`, `active`, `role:admin,editor,penulis`)

| URL | Keterangan |
|---|---|
| `GET /admin` | Dashboard |
| `/admin/artikel` | Resource: index, `buat`, store, `{id}/ubah`, update, destroy |
| `POST /admin/artikel/{id}/transisi` | Body: `aksi` (`kirim`, `kembalikan`, `tarik`, `terbitkan`, `batal-terbit`, `arsipkan`, `draf`) + `catatan?` + `published_at?` |
| `GET /admin/artikel/{id}/pratinjau` | Pratinjau dengan template publik |
| `POST /admin/artikel/{id}/simpan-otomatis` | (Could) simpan otomatis draf via fetch |
| `GET /admin/sampah`, `POST /admin/sampah/{id}/pulihkan` | (Should) Admin saja |
| `/admin/media` | index, upload (POST), update, destroy; `GET /admin/media/pilih` (JSON untuk pemilih media) |
| `/admin/kanal` (+ `/admin/kanal/{channel}/sub` untuk sub-kanal) | Admin saja |
| `/admin/tag`, `GET /admin/tag/cari?q=` | Editor dan admin; endpoint cari juga untuk penulis |
| `/admin/penulis` | Editor dan admin |
| `/admin/halaman` | index, edit, update. Admin saja |
| `/admin/pengguna` | Resource. Admin saja |
| `/admin/pengaturan` | edit, update. Admin saja |

Slug atau id yang tidak ada: `404`, bukan error. Pelanggaran izin: `403` dengan halaman ramah.

---

## 9. Layout global dan komponen publik

### Layout `layouts/app.blade.php`
- Skip link "Lompat ke konten", `x-site-header`, slot iklan leaderboard (jika `ads.enabled`), **satu** `<main id="konten">` (tidak boleh bersarang), `x-site-footer`, flash message.
- Slot: `title`, `description`, `og`, `jsonld`. `<html lang="id">`.
- Satu `@vite(['resources/css/app.css','resources/js/app.js'])`. Dilarang Tailwind CDN, Google Fonts, dan Material Symbols.
- Judul dan deskripsi default diambil dari `settings` (fallback `config/kronika.php`).

### Header `x-site-header` (prop `variant`: `home`|`inner`)
1. **Utility bar** (md ke atas): tanggal hari ini (Carbon, bahasa Indonesia), kolom cari (form GET `/cari`), tombol tema (jika fitur aktif), **area akun** (jika `auth_buttons`): tamu melihat tombol "MASUK"; pengguna masuk melihat avatar inisial dengan menu: Akun Saya, Simpanan, Panel Redaksi (hanya peran redaksi), Keluar.
2. **Masthead**: logo teks (tautan `/`) dan tagline miring.
3. **Bilah navigasi** (`sticky top-0`, tinggi maksimum 48px): Beranda + kanal dengan `show_in_menu` dan `is_active`, urut `sort_order`. Item aktif berwarna `accent`, garis bawah 2px, `aria-current="page"`. Logo kecil muncul di kiri saat masthead keluar layar (IntersectionObserver), tanpa menggeser layout.
4. **Mobile (di bawah md)**: bar atas berisi hamburger, logo di tengah, ikon cari. Hamburger membuka drawer (menu, kolom cari, tautan Masuk atau menu akun). Tutup dengan Esc, klik di luar, atau klik tautan. Atur `aria-expanded` dan kunci scroll body.

### Footer `x-site-footer`
Empat blok: profil (nama, `footer_description`, alamat, kontak dari `settings`), Kanal, Standar & Tata Kelola (tautan ke `/halaman/...` untuk halaman terbit), Layanan. Bar bawah: hak cipta dengan tahun dinamis. Mobile: ditumpuk satu kolom.

### Katalog komponen publik

| Komponen | Props utama | Perilaku |
|---|---|---|
| `x-icon` | `name`, `class` | SVG inline. Ikon: `search`, `menu`, `close`, `clock`, `arrow-right`, `link`, `printer`, `sun`, `moon`, `chevron-left`, `chevron-right`, `check`, `bookmark`, `bookmark-filled`, `user` |
| `x-article-card` | `article`, `variant` (`hero`,`medium`,`list`,`compact`,`text`) | Lihat tabel varian |
| `x-section-title` | `title`, `href?`, `linkLabel?` | Garis atas 2px, judul, tautan opsional |
| `x-kicker` | `label` | Label kategori kapital `accent` |
| `x-meta` | `article`, `showAuthor`, `showRead` | Penulis, waktu relatif, waktu baca, `<time datetime>` |
| `x-ad-slot` | `type` | Bagian 9.1 |
| `x-ranked-list` | `articles`, `showViews` | Daftar bernomor, angka serif besar |
| `x-breaking-bar` | `article` | Pita "TERKINI" satu baris (`truncate`) |
| `x-pagination` | `paginator` | Bernomor, `aria-label`, `aria-current`, mempertahankan query string |
| `x-tag-chip` | `tag`, `showCount` | `#Nama` ke `/tag/{slug}` |
| `x-image` | `image` (DTO `Image`), `ratio`, `priority` | `srcset`, rasio tetap (`aspect-ratio`), `loading="lazy"` kecuali `priority` (lalu `fetchpriority="high"`). Jika `image` kosong, pakai placeholder lokal berdasarkan hash id |
| `x-share-bar` | `title`, `url` | WhatsApp, X, Facebook, Salin Tautan |
| `x-reader-controls` | - | A−, A+, Baca Bersih, Cetak |
| `x-bookmark-button` | `article`, `saved` | Tombol "Simpan" (toggle) |
| `x-opinion-card` | `article` | Kartu opini dengan avatar inisial |
| `x-site-header`, `x-site-footer` | | |

Varian `x-article-card`:

| Varian | Susunan | Dipakai di |
|---|---|---|
| `hero` | Kicker, judul `headline-hero`, deck `lead`, meta, gambar 16:9 | Hero beranda |
| `medium` | Gambar 4:3, kicker, judul `headline-md`, ringkasan 2 baris, meta | Pilihan Editor, Baca Juga |
| `list` | Teks kiri, thumbnail 16:9 kanan (mobile: gambar di atas) | Kanal, pencarian, blok Nasional |
| `compact` | Jam, kicker, judul `headline-sm` | Terbaru |
| `text` | Seperti `list` tanpa gambar | Pencarian |

Seluruh area judul adalah tautan. Hover: judul berubah `accent` dan bergaris bawah, gambar tidak di-zoom.

### 9.1 Slot iklan `x-ad-slot`
Placeholder dengan **tinggi tetap** (tidak ada layout shift). Jika `ads.enabled = false`, tidak merender apa pun.

| Tipe | Desktop | Mobile | Posisi |
|---|---|---|---|
| `leaderboard` | 970×90 | 320×100 | Di bawah header, semua halaman publik |
| `banner` | 728×90 | 320×100 | Di tengah daftar dan di dalam isi artikel |
| `rectangle` | 300×250 | 300×250 | Sidebar atas |
| `halfpage` | 300×600, `sticky top-16` | **Disembunyikan** | Sidebar bawah |

Tampilan: kotak `bg-paper-alt` bergaris `line`, label "PARIWARA" (ukuran `kicker`) di atas, ukuran slot di tengah. Jatah maksimum per halaman: beranda 3, artikel 4, kanal dan pencarian 4.

---

## 10. Spesifikasi halaman publik

Semua halaman: konten 8 kolom + sidebar 4 kolom di `lg` ke atas (`lg:grid-cols-12`, jarak 40px, garis vertikal tipis). Di bawah `lg`: satu kolom, sidebar di bawah konten.

### Kontrak data (DTO) yang dipakai view

`Article`: `id`, `slug`, `title`, `deck`, `excerpt`, `kicker`, `channel` (Channel), `subChannel` (?SubChannel), `author` (Author), `editorName` (?string), `publishedAt` (Carbon), `updatedLabelAt` (?Carbon), `readMinutes`, `image` (?Image), `imageCaption`, `imageCredit`, `tags` (Tag[]), `bodyHtml` (string, sudah tersanitasi), `views`, `isBreaking`, `isFeatured`, `isEditorsPick`, `isOpinion`, `showInLensa`, `metaTitle`, `metaDescription`.
`Author`: `slug`, `name`, `jobTitle`, `initials`. `Channel`: `slug`, `name`, `description`, `subChannels`. `SubChannel`: `slug`, `name`. `Tag`: `slug`, `name`, `count`. `Image`: `src`, `srcset`, `alt`, `width`, `height`.

`NewsRepository` (interface):
`latest(n)`, `breaking()`, `featured(n)` (hero dan pendukung), `editorsPicks(n)`, `lensa(n)`, `opinions(n)`, `popular(n, ?channelSlug)`, `byChannel(slug, filters, perPage)`, `search(q, filters, perPage)`, `find(slug)`, `related(article, n)`, `byTag(slug, perPage)`, `byAuthor(slug, perPage)`, `channels()`, `menuChannels()`, `popularTags(n)`, `page(slug)`.

### Data dummy (Fase 1 sampai 4)
- 7 kanal menu: `ekonomi-bisnis`, `politik`, `nasional`, `internasional`, `teknologi`, `olahraga`, `opini` (+ boleh `budaya` non-menu), masing-masing 4 sampai 6 sub-kanal.
- Minimal **40 artikel**, **8 penulis**, **15 tag**, tersebar merata, tanggal bervariasi.
- Konten **fiktif dan netral**: tidak mengutip tokoh publik nyata, tidak membuat klaim faktual tentang lembaga nyata.
- `bodyHtml` berupa HTML dengan elemen yang diizinkan (bagian 14). Minimal 3 artikel berisi lengkap: `p`, `h2`, `.factbox`, `blockquote`, dan paragraf cukup banyak (≥ 6) agar iklan dalam isi muncul.
- File data disimpan di `app/Data/dummy/*.php`, dipindah ke `database/seeders/data/` pada Fase 5.

### 10.1 Beranda (`/`), header `home`
1. `x-breaking-bar` (artikel `isBreaking` terbaru dalam 24 jam; jika tidak ada, bar disembunyikan).
2. **Hero** (8 kolom): `hero` dari `featured` pertama + dua berita pendukung (grid 2 kolom: kicker, judul, ringkasan) dari `featured` berikutnya. Jika kurang dari 3 artikel `isFeatured`, lengkapi dari terbaru. 4 kolom: **Terbaru** (`compact` × 6) + tautan "Lihat Semua".
3. **Pilihan Editor**: 3 `medium`.
4. `x-ad-slot banner`.
5. **Nasional & Politik** (8 kolom): 4 `list` (grid 2 kolom), lalu **Kolom Opini & Esai** (2 `x-opinion-card`). Sidebar (4 kolom): **Terpopuler Hari Ini** (`x-ranked-list` 5 item) dan `rectangle`.
6. **Lensa Kronika**: 3 foto 3:2 dengan caption (dari `showInLensa`).
7. Footer.

Selesai jika: semua blok tampil, tidak ada overflow horizontal di 375px, gambar hero memakai `priority`, blok kosong disembunyikan rapi.

### 10.2 Artikel (`/berita/{slug}`), header `inner`
1. **Progress baca**: garis 2px `accent` di tepi atas layar, sesuai posisi scroll terhadap isi artikel.
2. Breadcrumb: `Beranda / {Kanal} / {judul dipotong}` (hanya tiga tingkat).
3. Kicker, `h1` (`headline-hero`), deck (`lead`, miring).
4. Byline: "Oleh {penulis}", editor, tanggal terbit, "Diperbarui {jam} WIB" (jika `updatedLabelAt`), waktu baca.
5. Strip utilitas: `x-share-bar`, `x-bookmark-button`, `x-reader-controls`.
6. Gambar utama 16:9 (`priority`), caption dan kredit.
7. **Isi** (kolom maksimum 720px): `bodyHtml` lewat `ArticleBodyRenderer` (bagian 14), dibungkus `.article-body`.
8. Tag, lalu kotak desk redaksi (teks verifikasi dan alamat ralat dari `settings.contact_email`).
9. Sidebar: `rectangle`, **Terpopuler di {Kanal}**, **Fokus Isu** (3 `compact` dengan thumbnail kecil dari kanal yang sama), `halfpage` (sticky).
10. **Baca Juga**: 3 `medium` dari `related()`.

Interaksi (Alpine):
- *Ukuran font*: A−/A+ mengubah skala isi artikel dalam 5 langkah (sekitar 85% sampai 130%), tersimpan di `localStorage` (`kronika:skala`), tombol nonaktif di batas.
- *Baca Bersih*: sembunyikan sidebar dan iklan, pusatkan kolom isi. `aria-pressed`.
- *Salin Tautan*: `navigator.clipboard`, fallback `execCommand`, label "Tersalin!" 2 detik.
- *Cetak*: `window.print()`; stylesheet cetak menyembunyikan header, footer, sidebar, iklan, strip utilitas (`print:hidden`).
- *Bagikan*: `https://wa.me/?text=`, `https://x.com/intent/post?url=&text=`, `https://www.facebook.com/sharer/sharer.php?u=`, semua `target="_blank" rel="noopener"`.
- *Simpan*: lihat bagian 11.3.

SEO: `<title>` (pakai `metaTitle` jika ada), meta description (`metaDescription` atau `excerpt`), Open Graph (gambar utama), `canonical`, JSON-LD `NewsArticle` (headline, datePublished, dateModified, author, image).

Pratinjau admin: halaman yang sama dengan banner "PRATINJAU: belum terbit", tanpa penghitung dibaca, dan `noindex`.

### 10.3 Kanal (`/kanal/{slug}`), dipakai ulang untuk tag dan penulis
1. Breadcrumb, label "DESK", judul (`headline-hero`, kapital), deskripsi, jumlah arsip.
2. Tab sub-kanal (`Semua` + sub-kanal) lewat `?sub=` (mobile: bisa digeser horizontal).
3. Pengurut: Terkini, Terpopuler, Pilihan Redaksi (`?urut=`; "Pilihan Redaksi" = `is_editors_pick` didahulukan).
4. Kartu unggulan (`list` besar) lalu daftar `list` (10 per halaman). `banner` setelah item ke-3.
5. `x-pagination`.
6. Sidebar: `rectangle`, **Terpopuler di Kanal Ini**, **Topik Hangat** (chip tag), **Kolom Pakar** (2 opini), `halfpage`.
7. Tag dan penulis: judul diganti ("Tag: #Nama", nama penulis beserta `jobTitle` dan `bio`), sub-kanal disembunyikan.
8. Kosong: "Belum ada artikel di kanal ini."

### 10.4 Pencarian (`/cari`)
1. Judul, form GET: `q` besar + tombol "Cari".
2. Teks hasil: "Menampilkan **N** hasil untuk *"kata kunci"*" (frasa miring `accent`).
3. Filter (GET, `<select>` dan chip; berfungsi tanpa JS): Kanal, Rentang waktu, Urutan, tombol "Terapkan".
4. Tagar berkaitan (chip dari `popularTags`).
5. Daftar hasil `list` atau `text`, kata kunci disorot `<mark class="bg-accent-soft text-accent">` memakai helper `highlight()` yang **meng-escape HTML dahulu** baru membungkus `<mark>`.
6. `banner` setelah item ke-3, `x-pagination` (8 per halaman).
7. Sidebar: `rectangle`, **Tag Terpopuler** (dengan jumlah artikel), **Paling Banyak Dibaca**, `halfpage`.
8. Kosong: "Tidak ada hasil untuk '…'." + saran tag populer. Tanpa `q`: tampilkan form dan tag populer.

### 10.5 Halaman statis dan 404
- Statis: judul, isi (`pages.body`), satu kolom 720px, gaya `.article-body`. Halaman tidak terbit atau tidak ada: 404.
- 404: judul, kolom cari, 5 artikel terbaru.

### 10.6 Halaman akun dan auth
Lihat bagian 11. Tata letak satu kolom sempit (maks 440px untuk form auth), tanpa sidebar dan tanpa iklan.

---

## 11. Autentikasi dan akun pembaca

### 11.1 Aturan umum
- Login dengan email + kata sandi, opsi "Ingat saya". **Throttle**: 5 percobaan per menit per kombinasi email+IP (`RateLimiter`).
- Pesan error login generik ("Email atau kata sandi salah."). Jangan membocorkan apakah email terdaftar. Akun nonaktif: "Akun Anda dinonaktifkan. Hubungi redaksi."
- Setelah login: peran redaksi → tujuan sebelumnya (`intended`) atau `/admin`; `pembaca` → `intended` atau `/`. Regenerasi sesi saat login dan invalidasi sesi saat logout.
- Daftar: nama, email (unik), kata sandi (min 8, konfirmasi), peran dipaksa `pembaca`. Throttle 5 per jam per IP. Jika `email_verification` aktif: kirim tautan verifikasi dan tombol Simpan membutuhkan email terverifikasi.
- Lupa sandi: kirim tautan lewat `Password` broker. Respons selalu sama ("Jika email terdaftar, tautan telah dikirim."). Throttle 3 per menit. Di lokal email masuk ke `storage/logs`.
- `must_change_password = true`: setelah login pengguna dialihkan ke `/akun` untuk mengganti sandi sebelum mengakses halaman lain.
- Middleware `EnsureActive` memutus sesi pengguna nonaktif.

### 11.2 Halaman akun
- `/akun`: ubah nama dan email (perubahan email me-reset verifikasi jika fitur aktif), ganti kata sandi (kata sandi lama wajib), tautan ke Simpanan.
- `/akun/simpanan`: daftar artikel tersimpan (`list`, terbaru disimpan dulu, 10 per halaman) dengan tombol hapus. Kosong: "Belum ada artikel tersimpan."

### 11.3 Simpan artikel
- Tombol "Simpan" di halaman artikel (`x-bookmark-button`): ikon `bookmark` / `bookmark-filled`, `aria-pressed`, label berubah ("Simpan" / "Tersimpan").
- Tamu menekan tombol: diarahkan ke `/masuk` dengan `intended` = halaman artikel.
- Dengan JS: `fetch` POST (header CSRF), ubah tampilan langsung. Tanpa JS: form POST dan redirect kembali.
- Throttle 60 per menit.

---

## 12. Alur editorial

### 12.1 Status dan transisi

| Dari | Ke | Aksi (`aksi`) | Siapa | Syarat |
|---|---|---|---|---|
| `draft` | `review` | `kirim` | Penulis (milik sendiri), editor, admin | Lolos validasi "kirim" |
| `review` | `draft` | `kembalikan` | Editor, admin | `catatan` wajib (disimpan di `review_note`) |
| `review` | `draft` | `tarik` | Penulis pemilik | - |
| `draft`/`review` | `published` | `terbitkan` | Editor, admin | Lolos validasi "terbit"; `published_at` default sekarang, boleh masa depan (terjadwal) |
| `published` | `draft` | `batal-terbit` | Editor, admin | Mengosongkan label Utama dan Breaking |
| `published` | `archived` | `arsipkan` | Editor, admin | - |
| `archived` | `draft` | `draf` | Editor, admin | - |

Aturan edit: penulis hanya bisa mengubah artikel miliknya saat `draft`. Setelah `review`, `published`, atau `archived`, form penulis dikunci (read-only). Editor dan admin bisa mengedit semua status. Menyimpan perubahan pada artikel `published` oleh editor/admin menampilkan kotak centang **"Tandai sebagai diperbarui"** yang mengisi `updated_label_at` dengan waktu sekarang.

Setiap transisi dan penyimpanan oleh editor/admin membuat satu baris `article_revisions` (jika fitur revisi dikerjakan) dan membersihkan cache konten.

### 12.2 Validasi (FormRequest)

| Konteks | Aturan |
|---|---|
| Simpan draf | `title` wajib (maks 160). Lainnya opsional dengan batas tipe/panjang tabel bagian 7 |
| `kirim` | Draf + `channel_id` wajib, `body_text` minimal 100 karakter, `featured_media_id` wajib |
| `terbitkan` | Semua syarat `kirim` + `author_id` wajib + media utama punya `alt` + `published_at` valid + `excerpt` (terisi otomatis bila kosong) |
| Umum | `slug` unik, format `a-z0-9-`, maks 190; `tags` maksimum 8 item, tiap nama maks 40 karakter; `image_caption` maks 200; `image_credit` maks 100; `meta_title` maks 70; `meta_description` maks 160; `sub_channel_id` harus milik `channel_id` terpilih |
| Label | Hanya editor/admin yang boleh mengubah `is_*` dan `show_in_lensa`. Penulis yang mengirim nilai tersebut diabaikan di sisi server |

Pesan error dalam bahasa Indonesia, tampil di bawah kolom terkait.

### 12.3 Slug dan isi
- Slug otomatis dari judul (`Str::slug`), unik dengan akhiran `-2`, `-3`. Dapat diedit selama belum terbit; setelah terbit hanya admin dan editor yang boleh mengubah (tampilkan peringatan bahwa tautan lama akan rusak).
- Saat simpan: sanitasi `body`, hitung `body_text`, `read_minutes`, isi `excerpt` otomatis (200 karakter pertama `body_text`, dipotong di batas kata, diakhiri "…") bila kosong.
- Tag: input bebas dengan autocomplete (`/admin/tag/cari`); tag baru otomatis dibuat (slug unik).

---

## 13. Media dan gambar

- **Unggah**: input `multiple` dan seret-lepas. Jenis: JPEG, PNG, WebP. Maks 5 MB per berkas. Lebar minimum 800px. Validasi MIME dari **isi berkas** (bukan hanya ekstensi). Nama berkas asli tidak dipakai sebagai nama penyimpanan.
- **Pemrosesan** (`MediaProcessor`, driver GD): baca gambar, terapkan orientasi EXIF, buang metadata EXIF (privasi, termasuk GPS), hasilkan tiga varian WebP (kualitas ±82): `large` 1600px, `medium` 960px, `thumb` 480px (lebar maksimum, jangan diperbesar). Simpan di disk `public` pada `media/{Y}/{m}/{uuid}-{varian}.webp`. Catat `width`, `height` (varian `large`), dan `variants` (json).
- **Atribut**: `alt`, `caption`, `credit` dapat diedit di pustaka media. Gambar utama artikel memakai `alt` dari media dan `image_caption`/`image_credit` milik artikel (default diisi dari media, bisa diubah per artikel).
- **Hapus**: ditolak jika dipakai (`featured_media_id` artikel atau tertanam di `body`), pesan: "Media masih dipakai oleh N artikel." Hapus berkas semua varian dari disk saat record dihapus.
- **DTO `Image`**: `src` = `large`, `srcset` = `thumb 480w, medium 960w, large 1600w`, `alt`, `width`, `height`.
- **Pemilih media** (modal, Alpine): daftar kisi dengan pencarian, paginasi, unggah langsung, memilih mengisi `featured_media_id` atau menyisipkan gambar ke editor.
- Setelah `php artisan storage:link`, URL publik lewat `Storage::disk('public')->url()`.

---

## 14. Editor teks, sanitasi, dan render isi

### Editor admin (TipTap, hanya di bundel admin)
Toolbar: Tebal, Miring, H2, H3, Tautan, Daftar poin, Daftar angka, **Kutipan** (menjadi `blockquote`, ditampilkan sebagai kutipan menonjol), **Poin Utama** (node kustom `div.factbox` berisi judul dan daftar), Gambar (lewat pemilih media; menyisipkan `figure > img + figcaption`), Urungkan, Ulangi, Bersihkan format. Tempel dari Word/web harus dibersihkan (paste bersih). Tampilkan jumlah kata dan perkiraan menit baca. Keluaran HTML disimpan ke `<textarea name="body" hidden>`. Editor harus tetap menampilkan konten dengan benar saat form gagal validasi (nilai lama dipulihkan).

### Elemen HTML yang diizinkan (`HtmlSanitizer`, profil `article`)
`p`, `br`, `h2`, `h3`, `strong`, `em`, `ul`, `ol`, `li`, `blockquote`, `cite`, `a` (`href`, `target`, `rel`), `figure`, `figcaption`, `img` (`src`, `alt`, `width`, `height`), `hr`, `div` dengan kelas `factbox` saja, `p` dengan kelas `factbox-title` saja.
Aturan: `h1` dan `h4` ke atas, `script`, `style`, `iframe`, atribut `on*`, dan atribut `style` **dihapus**. Skema URL hanya `http`, `https`, `mailto`. Tautan eksternal diberi `rel="noopener noreferrer"` dan `target="_blank"`. `img[src]` hanya boleh menunjuk ke penyimpanan media situs sendiri; gambar dari domain lain dibuang.
Sanitasi dilakukan **saat disimpan** (dan sekali lagi tidak perlu saat render). Profil terpisah `page` (untuk `pages.body`) memakai daftar yang sama.

### `ArticleBodyRenderer` (saat render publik)
- Menyisipkan satu `x-ad-slot banner` setelah paragraf tingkat-atas ke-3 jika isi memiliki minimal 6 paragraf.
- Menambahkan `loading="lazy"` dan `decoding="async"` pada gambar dalam isi.
- Mengembalikan HTML siap tampil. Drop cap cukup lewat CSS.

---

## 15. Pencarian, populer, penghitung dibaca, cache

### Pencarian
- MySQL/MariaDB: `MATCH(title, excerpt, body_text) AGAINST (? IN BOOLEAN MODE)` dengan kata kunci diberi bobot awalan (`kata*`), **parameter di-bind** (jangan menyambung string SQL). Tambahkan kecocokan nama tag lewat subquery `LIKE`.
- Kata kunci kurang dari 3 karakter, atau driver selain MySQL/MariaDB (tes SQLite): pakai `LIKE` pada `title`, `excerpt`, dan tag.
- Urutan `relevan` memakai skor `MATCH` (di fallback: kecocokan judul dahulu, lalu terbaru). Filter `kanal`, `rentang`, dan `urut` sesuai bagian 8. Selalu pakai scope `published()`.
- Jika FULLTEXT bermasalah di lingkungan lokal, turun ke `LIKE` dan catat di `docs/ASSUMPTIONS.md`.

### Populer
`popular(n, ?channel)`: jumlahkan `article_views_daily.views` untuk **hari ini dan kemarin**. Jika hasil kurang dari `n`, lengkapi dengan `views_total` tertinggi. Label di UI tetap "Terpopuler Hari Ini".

### Penghitung dibaca (`ViewCounter`)
Dipanggil di `ArticleController@show`. **Jangan** menghitung jika: pratinjau, pengguna sedang login sebagai redaksi, User-Agent mengandung kata bot/crawler/spider, atau artikel yang sama sudah dihitung pada sesi yang sama dalam 30 menit terakhir (kunci sesi `viewed.{id}`). Penambahan memakai `upsert` pada `article_views_daily` dan `increment('views_total')`.

### Cache konten (`ContentCache`, prioritas Should)
Cache blok beranda, daftar populer, menu kanal, dan `settings` selama 60 detik memakai kunci berversi: `Cache::remember("v{$version}:home.blocks", 60, ...)`. Versi (`content.version`) dinaikkan saat artikel, kanal, tag, atau pengaturan berubah. Jangan bergantung pada cache tags (driver `database` tidak mendukungnya).

---

## 16. Panel admin

### Layout `layouts/admin.blade.php`
- Sidebar kiri (lebar 240px) + topbar. Menu menurut peran: Dashboard, Artikel, Media, Tag, Penulis, Kanal*, Halaman*, Pengguna*, Pengaturan* (*admin saja), "Lihat Situs" (tab baru). Topbar: nama pengguna, peran, Akun Saya, Keluar.
- Gaya: token yang sama, sans-serif (Inter) untuk seluruh UI admin, datar, tanpa bayangan. Judul halaman memakai `headline-lg`.
- Layar tablet ke atas adalah target utama. Mobile: sidebar menjadi drawer, tabel bisa digeser horizontal. Admin **tidak** perlu mode gelap.
- Halaman admin `noindex` dan memakai `<title>` "… · Panel Redaksi".

### Komponen admin (`components/admin/`)
`x-admin.page-header` (judul + aksi), `x-admin.table` (responsif, status kosong), `x-admin.badge` (status), `x-admin.field` (label, kontrol, bantuan, error), `x-admin.button` (varian `primary`, `secondary`, `danger`), `x-admin.flash` (sukses/error, dapat ditutup), `x-admin.confirm` (modal konfirmasi Alpine untuk aksi hapus), `x-admin.filter-bar`, `x-admin.empty`, dan memakai ulang `x-pagination`.

Badge status: Draf (abu), Ditinjau (kuning), Terbit (hijau `up`), Terjadwal (biru), Diarsipkan (abu gelap).

### Halaman admin

**Dashboard**
- Kartu angka: Draf saya (penulis) atau total Draf (editor/admin), Menunggu tinjauan, Terbit hari ini, Total terbit.
- "Perlu ditinjau" (editor/admin): 10 artikel `review` tertua, tautan ke tinjauan.
- "Artikel saya" (penulis): 10 terbaru milik sendiri dengan statusnya, serta catatan editor yang dikembalikan.
- "Terpopuler 7 hari": 5 artikel, daftar saja tanpa grafik.

**Artikel: daftar**
Kolom: Judul (dengan label kecil Utama/Breaking/Pilihan/Opini/Lensa bila ada), Kanal, Penulis, Status, Tanggal terbit, Dibaca, Aksi. Filter: pencarian judul, status, kanal, penulis (editor/admin). Penulis hanya melihat artikelnya sendiri. 20 per halaman, urut `updated_at` terbaru. Aksi baris: Ubah, Pratinjau, Hapus (sesuai izin).

**Artikel: form buat/ubah** (dua kolom: utama + sisi)
- Utama: Judul, Slug, Deck, **Editor isi (TipTap)**, Ringkasan.
- Sisi: panel **Terbit** (status saat ini, tombol aksi sesuai izin dan status: Simpan draf, Kirim untuk ditinjau, Terbitkan/Jadwalkan dengan pemilih tanggal-waktu, Batal terbit, Arsipkan, Pratinjau, Hapus), kotak **Catatan editor** (jika `review_note`), **Kanal** + **Sub-kanal** (select bertingkat), **Kicker**, **Gambar utama** (pemilih media + pratinjau + caption + kredit), **Tag** (input autocomplete), **Penulis** (select; default profil penulis milik pengguna; ubah hanya editor/admin), **Editor** (select, editor/admin), **Label** (5 sakelar, editor/admin), **SEO** (lipatan: meta title/description dengan penghitung karakter), kotak centang "Tandai sebagai diperbarui" (hanya saat edit artikel terbit).
- Peringatan keluar halaman jika ada perubahan belum disimpan.
- Form terkunci (read-only) sesuai aturan bagian 12.1, dengan pesan penjelasan.
- (Could) simpan otomatis draf setiap 60 detik via fetch.

**Media**: kisi thumbnail, unggah, pencarian nama, klik membuka panel ubah (alt, caption, kredit, info ukuran, tombol Hapus), paginasi 24 per halaman.

**Kanal** (admin): daftar berurut `sort_order` dengan tombol naik/turun, form (nama, slug, deskripsi, tampil di menu, aktif). Sub-kanal dikelola di halaman kanal (tambah, ubah, urutkan, hapus). Hapus kanal ditolak jika masih memiliki artikel ("Kanal masih memiliki N artikel."). Hapus sub-kanal mengosongkan `sub_channel_id` artikel.

**Tag** (editor/admin): daftar dengan jumlah artikel, ubah nama/slug, hapus (melepas dari artikel). Penggabungan tag (Could).

**Penulis** (editor/admin): daftar, form (nama, slug, jabatan, bio, kaitkan ke akun opsional), hapus ditolak jika masih punya artikel.

**Halaman** (admin): daftar enam halaman baku, form ubah (judul, isi dengan editor yang sama, terbit/tidak).

**Pengguna** (admin): daftar (filter peran, status, pencarian), form buat/ubah (nama, email, peran, aktif, kata sandi awal, kotak "Wajib ganti kata sandi saat masuk berikutnya"). Aturan keselamatan admin sesuai bagian 2. Pembuatan pengguna `penulis`/`editor` membuat profil `authors`. Tombol "Atur ulang kata sandi" mengirim tautan reset.

**Pengaturan** (admin): form kunci `settings` (bagian 7). Perubahan menaikkan versi cache.

---

## 17. Data awal dan perintah artisan

**Seeder** (`DatabaseSeeder` memanggil berurutan): `ChannelSeeder` (kanal dan sub-kanal), `AuthorSeeder` (8 profil), `TagSeeder` (15), `PageSeeder` (6 halaman: `tentang`, `redaksi`, `pedoman-media-siber`, `kode-etik`, `kebijakan-koreksi`, `kontak`, berisi teks fiktif), `ArticleSeeder` (40 artikel dari `database/seeders/data/`, status `published`, `published_at` tersebar, sebagian label Utama/Pilihan/Opini/Lensa, plus views harian acak), `SettingSeeder`, dan `UserSeeder`.

`UserSeeder` **hanya di lingkungan `local`**: `admin@kronika.test`, `editor@kronika.test`, `penulis@kronika.test`, `pembaca@kronika.test`, kata sandi `password`. Di lingkungan lain seeder ini tidak membuat akun apa pun.

Artikel seed tidak punya media; `x-image` memakai placeholder lokal.

**Perintah**: `php artisan kronika:create-admin {email} {name}` (meminta kata sandi secara interaktif, membuat admin aktif). Tolak jika email sudah ada.

---

## 18. Keamanan

- Otorisasi di server untuk setiap aksi (Policy + middleware), diuji di tes.
- Semua form memakai CSRF. Aksi mengubah data memakai metode POST/PUT/DELETE, tidak pernah GET.
- Sanitasi HTML saat simpan (bagian 14). Output lain di Blade selalu di-escape (`{{ }}`); `{!! !!}` hanya untuk `bodyHtml` yang sudah tersanitasi dan hasil `highlight()`.
- Mass assignment: gunakan `$fillable` eksplisit. Kolom `role`, `is_active`, `status`, `is_*` tidak boleh diisi dari input pengguna biasa.
- Unggahan: validasi MIME dari isi berkas, batas ukuran, nama acak, simpan di luar `public/` langsung (lewat disk `public` + symlink), re-encode ke WebP (menghapus muatan tersembunyi).
- Rate limit: login, daftar, lupa sandi, pencarian (30/menit/IP), simpan artikel.
- Kata sandi memakai hashing bawaan Laravel. Jangan mencatat kata sandi atau token di log.
- Cookie sesi `HttpOnly`, `SameSite=Lax`; `Secure` saat HTTPS (atur lewat `.env`).
- Parameter query pencarian selalu di-bind. Tidak ada SQL mentah dengan input pengguna.
- Jangan menampilkan jejak error pada produksi (`APP_DEBUG=false` di dokumentasi deployment).

---

## 19. Responsif, aksesibilitas, performa

### Responsif (uji 375, 768, 1024, 1280px)

| Area | Mobile (<768) | Tablet (768 sampai 1023) | Desktop (≥1024) |
|---|---|---|---|
| Header | Hamburger, logo tengah, ikon cari | Utility bar + nav geser | Penuh, nav sticky |
| Grid | 1 kolom | 1 kolom, kartu 2 sampai 3 kolom | 8 + 4 |
| Hero | Judul 28/34 | 40/48 | 40/48 |
| Isi artikel | 18/30 | 20/34 | 20/34 |
| Sidebar | Di bawah konten | Di bawah konten | Samping, `halfpage` sticky |
| Iklan | 320×100 dan 300×250 | Sama seperti desktop | Penuh |

Tidak boleh ada scroll horizontal pada `body`. Elemen lebar (tabel) scroll di dalam wadahnya sendiri.

### Aksesibilitas (wajib)
Satu `<h1>` per halaman, hierarki berurutan; landmark `header`, `nav` (dengan `aria-label`), `main`, `aside`, `footer`; kontras teks ≥ 4.5:1; semua elemen interaktif dapat dijangkau keyboard dan fokus terlihat; `alt` bermakna pada gambar (dekoratif `alt=""`); `prefers-reduced-motion` dihormati; ikon mandiri punya `aria-label`, ikon dekoratif `aria-hidden="true"`; form punya `<label>` terhubung, error terhubung lewat `aria-describedby`, modal menjebak fokus dan menutup dengan Esc.

### Performa (wajib)
Font variable self-host dengan `font-display: swap` (subset latin); gambar `loading="lazy"` kecuali hero dan selalu punya `aspect-ratio`; JS publik hanya Alpine dan skrip interaksi (target < 60 KB gzip); query publik memakai eager loading dan indeks (tidak ada N+1, periksa dengan `Model::preventLazyLoading()` di lokal); target Lighthouse mobile pada build produksi lokal: Performance ≥ 90, Accessibility ≥ 95, CLS < 0.1 untuk beranda dan artikel.

---

## 20. Tes

Gunakan kerangka tes yang terpasang (PHPUnit atau Pest). Konfigurasi tes memakai SQLite memori (FULLTEXT dilewati, pencarian jatuh ke `LIKE`).

Cakupan minimum:
- **Rute publik**: `/`, kanal, artikel, `/cari`, `/cari?q=…`, tag, penulis, halaman statis mengembalikan 200; slug tak dikenal 404.
- **Visibilitas**: artikel `draft`, `review`, `archived`, terhapus, atau `published_at` di masa depan **tidak** tampil di beranda, kanal, pencarian, maupun URL langsung (404).
- **Auth**: daftar (peran dipaksa `pembaca`), masuk, keluar, throttle login, akun nonaktif ditolak, alur reset sandi, pengalihan setelah login menurut peran.
- **Otorisasi (matriks bagian 2)**: pembaca ditolak (403/redirect) di `/admin`; penulis tidak bisa mengedit artikel orang lain, tidak bisa menerbitkan, tidak bisa mengubah label; editor tidak bisa mengakses kanal, pengguna, pengaturan; admin tidak bisa menonaktifkan diri sendiri atau admin terakhir.
- **Alur editorial**: setiap transisi valid dan setiap transisi tidak valid ditolak; validasi `kirim` dan `terbitkan`; catatan wajib saat `kembalikan`.
- **Sanitasi**: `<script>`, `onerror`, `iframe`, `style`, `javascript:` dan gambar dari domain lain dibuang dari `body`; `highlight()` aman terhadap `q=<script>`.
- **Media**: unggahan valid menghasilkan tiga varian; berkas bukan gambar, ukuran berlebih, atau MIME palsu ditolak; hapus media terpakai ditolak.
- **Simpan artikel**: toggle bookmark, daftar simpanan, tamu dialihkan ke login.
- **Penghitung dibaca**: bertambah sekali per sesi per 30 menit, tidak bertambah untuk bot dan pratinjau.
- **Pencarian**: filter kanal, rentang, urutan, dan paginasi mempertahankan query.

`php artisan test` harus lulus penuh.

---

## 21. Fase pengerjaan

### Fase 0: Persiapan
Atur `.env` (bagian 24), buat database, `config/kronika.php`, install paket (bagian 3), struktur folder, `docs/ASSUMPTIONS.md`, dua entri Vite. **Selesai jika:** `npm run dev` jalan, halaman uji menampilkan `font-serif` dan `bg-paper-alt` dengan benar, `php artisan migrate` berhasil ke MySQL.

### Fase 1: Fondasi publik
Token (`app.css`), layout, `x-site-header` (tanpa menu akun dulu), `x-site-footer`, semua komponen publik bagian 9, DTO, `DummyNewsRepository` dan data dummy. **Selesai jika:** halaman sementara `/_komponen` (hanya development) menampilkan semua komponen dan varian di 375 dan 1280px.

### Fase 2: Beranda
Bagian 10.1. **Selesai jika:** kriteria 10.1 terpenuhi.

### Fase 3: Artikel
Bagian 10.2 (tanpa tombol Simpan; `ArticleBodyRenderer` dan `.article-body` termasuk), JSON-LD. **Selesai jika:** kriteria 10.2 terpenuhi dan empat interaksi berfungsi.

### Fase 4: Kanal, pencarian, halaman lain
Bagian 10.3 sampai 10.5. **Selesai jika:** kriteria masing-masing terpenuhi dan tes rute lulus.

### Fase 5: Database dan model
Semua migrasi bagian 7, model, relasi, enum, scope `published()`, Policy kerangka, seeder (bagian 17), `EloquentNewsRepository`, `ViewCounter`, `HtmlSanitizer`. Pindahkan data dummy ke `database/seeders/data/`, hapus `DummyNewsRepository`, set `KRONIKA_DATA_SOURCE=database`. Pencarian dengan FULLTEXT dan fallback.
**Selesai jika:** `php artisan migrate:fresh --seed` berhasil, seluruh halaman publik tampil identik dari database, tes visibilitas, pencarian, dan penghitung dibaca lulus, tidak ada N+1.

### Fase 6: Autentikasi dan akun pembaca
Bagian 11: login, daftar, reset sandi, profil, ganti sandi, Simpan artikel dan halaman simpanan, menu akun di header (desktop dan drawer mobile), middleware `EnsureRole` dan `EnsureActive`, `CreateAdmin`. **Selesai jika:** semua alur bagian 11 berfungsi dan tes auth lulus.

### Fase 7: Admin, inti redaksi
`layouts/admin`, komponen admin, Dashboard, **Artikel** (daftar, form, alur editorial bagian 12, pratinjau), **Media** (bagian 13), **editor TipTap** dan sanitasi (bagian 14), tag autocomplete. **Selesai jika:** penulis dapat menulis dan mengirim artikel dengan gambar, editor dapat mengembalikan dengan catatan, menerbitkan, dan menjadwalkan, hasilnya tampil benar di situs publik, dan tes otorisasi, alur editorial, sanitasi, serta media lulus.

### Fase 8: Admin, pengelolaan
Kanal dan sub-kanal, tag, penulis, halaman statis, pengguna, pengaturan. Menu dan footer publik membaca dari database. **Selesai jika:** perubahan kanal, menu, halaman, dan pengaturan langsung tercermin di situs publik, aturan keselamatan admin teruji.

### Fase 9: Penyelesaian
Cache konten berversi, revisi artikel dan sampah (Should), simpan otomatis (Could), dark mode publik (tombol tema, `localStorage` `kronika:tema`, awal mengikuti `prefers-color-scheme`, skrip kecil di `<head>` mencegah kilatan; set `features.dark_mode` ke `true`), audit responsif, aksesibilitas, performa, dan keamanan (bagian 18 dan 19), SEO dasar semua halaman, hapus rute `/_komponen` dan kode mati, ringkas `docs/ASSUMPTIONS.md`, tulis `README.md` (cara setup lokal dan akun demo). **Selesai jika:** Definition of Done di bawah terpenuhi.

### Definition of Done global
- `npm run build` dan `php artisan test` berhasil.
- `php artisan migrate:fresh --seed` berhasil di MySQL kosong.
- Tidak ada error di konsol browser dan tidak ada N+1 pada halaman publik.
- Tidak ada hex atau `text-[..px]` di Blade (cek lewat pencarian).
- Tidak ada referensi ke Tailwind CDN, Google Fonts, atau font ikon.
- Bundel publik tidak memuat TipTap.
- Semua UI berbahasa Indonesia.

---

## 22. Di luar cakupan (jangan dikerjakan)

Komentar pembaca, newsletter (backend), multi-bahasa (EN/中文), tanggal Hijriah, ticker pasar nyata, manajemen iklan di admin dan iklan sungguhan, RSS, sitemap, notifikasi email ke redaksi, riwayat baca, login sosial, autentikasi dua faktor, impor artikel dari sumber lain, REST API publik, penerapan (deployment), antrean berjalan di latar belakang, pencarian eksternal (Meilisearch, Algolia, dan sejenisnya), pengeditan gambar (crop dan filter) di admin.

---

## 23. Teks antarmuka baku

| Konteks | Teks |
|---|---|
| Pita breaking | TERKINI |
| Daftar terbaru | Terbaru, Lihat Semua |
| Blok pilihan | Pilihan Editor |
| Populer | Terpopuler Hari Ini, Terpopuler di Kanal Ini |
| Artikel terkait | Baca Juga |
| Iklan | PARIWARA |
| Kolom cari | Cari arsip laporan… |
| Waktu baca | `{n} menit baca` |
| Penulis | Oleh `{nama}` |
| Pembaruan | Diperbarui `{jam}` WIB |
| Bagikan | Bagikan: WhatsApp, X, Facebook, Salin Tautan, Tersalin! |
| Kontrol baca | A−, A+, Baca Bersih, Cetak |
| Simpan | Simpan, Tersimpan |
| Paginasi | Sebelumnya, Berikutnya |
| Kosong | Tidak ada hasil untuk "…". / Belum ada artikel di kanal ini. / Belum ada artikel tersimpan. |
| Auth | Masuk, Daftar, Keluar, Lupa kata sandi?, Ingat saya, Akun Saya, Simpanan, Panel Redaksi |
| Status | Draf, Ditinjau, Terbit, Terjadwal, Diarsipkan |
| Aksi editorial | Simpan draf, Kirim untuk ditinjau, Kembalikan ke penulis, Tarik kembali, Terbitkan, Jadwalkan, Batal terbit, Arsipkan, Pratinjau, Hapus |
| Skip link | Lompat ke konten |

---

## 24. Lampiran: setup lokal

`.env` (Laragon + MySQL/MariaDB):

```
APP_NAME=KRONIKA
APP_ENV=local
APP_DEBUG=true
APP_URL=http://kronika.test
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kronika
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=public
MAIL_MAILER=log
IMAGE_DRIVER=gd

KRONIKA_DATA_SOURCE=dummy
```

Perintah awal:

```bash
composer require mews/purifier intervention/image-laravel
npm install alpinejs @fontsource-variable/newsreader @fontsource-variable/inter
npm install @tiptap/core @tiptap/starter-kit   # + extension lain sesuai kebutuhan editor
php artisan storage:link
php artisan migrate --seed        # mulai Fase 5
php artisan kronika:create-admin admin@contoh.id "Nama Admin"   # mulai Fase 6
```

Buat database `kronika` (kolasi `utf8mb4_unicode_ci`) sebelum `migrate`. Pastikan `php.ini` mengaktifkan `gd`, `fileinfo`, `mbstring`, `pdo_mysql`, dan `memory_limit` minimal 256M.
