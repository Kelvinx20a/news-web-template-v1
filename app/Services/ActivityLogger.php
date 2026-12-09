<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Notification;
use Illuminate\Support\Facades\Route;

class ActivityLogger
{
    /** Notifikasi hanya menampilkan sebagian perubahan agar kartu tetap ringkas. */
    protected const MAX_NOTIFICATION_FIELDS = 3;
    protected const MAX_NOTIFICATION_VALUE_WIDTH = 48;

    protected const ACTION_TITLES = [
        'login_success' => 'Berhasil masuk',
        'login_failed' => 'Percobaan masuk gagal',
        'login_locked' => 'Akun terkunci sementara',
        'logout' => 'Berhasil keluar',
        'article_created' => 'Artikel dibuat',
        'article_updated' => 'Artikel diperbarui',
        'article_deleted' => 'Artikel dihapus',
        'article_bulk_deleted' => 'Beberapa artikel dihapus',
        'article_restored' => 'Artikel dipulihkan',
        'article_status' => 'Status artikel diubah',
        'breaking_news_set' => 'Breaking News ditambahkan',
        'breaking_news_updated' => 'Breaking News diperbarui',
        'breaking_news_deleted' => 'Breaking News dihapus',
        'breaking_news_bulk_deleted' => 'Beberapa Breaking News dihapus',
        'breaking_news_restored' => 'Breaking News dipulihkan',
        'breaking_news_cleared' => 'Breaking News dinonaktifkan',
        'breaking_news_reordered' => 'Urutan Breaking News diubah',
        'article_media' => 'Media artikel diubah',
        'user_created' => 'Pengguna ditambahkan',
        'user_updated' => 'Pengguna diperbarui',
        'user_deleted' => 'Pengguna dihapus',
        'user_bulk_deleted' => 'Beberapa pengguna dihapus',
        'user_restored' => 'Pengguna dipulihkan',
        'account_updated' => 'Akun diperbarui',
        'channel_created' => 'Kategori ditambahkan',
        'channel_deleted' => 'Kategori dihapus',
        'tag_created' => 'Kata kunci ditambahkan',
        'tag_deleted' => 'Kata kunci dihapus',
        'video_created' => 'Video ditambahkan',
        'video_updated' => 'Video diperbarui',
        'video_deleted' => 'Video dihapus',
        'video_bulk_deleted' => 'Beberapa video dihapus',
        'video_restored' => 'Video dipulihkan',
        'video_category_created' => 'Kategori video ditambahkan',
        'video_category_updated' => 'Kategori video diperbarui',
        'video_category_deleted' => 'Kategori video dihapus',
        'ad_created' => 'Iklan ditambahkan',
        'ad_updated' => 'Iklan diperbarui',
        'ad_deleted' => 'Iklan dihapus',
        'ad_bulk_deleted' => 'Beberapa iklan dihapus',
        'ad_restored' => 'Iklan dipulihkan',
        'ad_status' => 'Status iklan diubah',
        'undo_restored' => 'Data dipulihkan',
    ];

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function actionOptions(): array
    {
        return collect(self::ACTION_TITLES)
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    public function log(string $action, string $description, array $options = []): ActivityLog
    {
        $user = $options['user'] ?? auth()->user();
        $request = $options['request'] ?? request();
        $actorName = $user?->name ?: ($options['actor_name'] ?? 'Pengunjung');
        $actorRole = $user ? $user->displayRole() : ($options['actor_role'] ?? 'Sistem');
        $accountType = $user?->account_type ?: 'internal';
        $userAgent = $request?->userAgent();

        $log = ActivityLog::create([
            'user_id' => $user?->id,
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'account_type' => $accountType,
            'action' => $action,
            'subject_type' => $options['subject_type'] ?? null,
            'subject_id' => $options['subject_id'] ?? null,
            'subject_label' => $options['subject_label'] ?? null,
            'description' => $description,
            'old_values' => $options['old_values'] ?? null,
            'new_values' => $options['new_values'] ?? null,
            'changed_fields' => $options['changed_fields'] ?? null,
            'ip_address' => $request?->ip(),
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        $this->notify($log, $user, $options);

        return $log;
    }

    public function titleFor(string $action): string
    {
        return self::ACTION_TITLES[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }

    public function toast(ActivityLog $log, string $type = 'updated', array $extra = []): array
    {
        return array_merge([
            'type' => $type,
            'area' => $this->areaFor($log->subject_type),
            'title' => $this->titleFor($log->action),
            'message' => $log->description,
            'details' => self::compactChanges($log->changed_fields ?: []),
        ], $extra);
    }

    /**
     * Potong daftar perubahan untuk tampilan ringkas (toast dan notifikasi).
     * Log lengkap tetap disimpan apa adanya untuk keperluan audit.
     *
     * @return array<int, array{field: string, old: string, new: string}>
     */
    public static function compactChanges(
        array $changes,
        int $limit = self::MAX_NOTIFICATION_FIELDS,
        int $width = self::MAX_NOTIFICATION_VALUE_WIDTH,
    ): array {
        return array_map(
            static fn (array $change) => [
                'field' => (string) ($change['field'] ?? 'Data'),
                'old' => mb_strimwidth((string) ($change['old'] ?? '-'), 0, $width, '…'),
                'new' => mb_strimwidth((string) ($change['new'] ?? '-'), 0, $width, '…'),
            ],
            array_slice($changes, 0, $limit),
        );
    }

    /**
     * Bandingkan dua snapshot yang sudah berisi nilai siap tampil.
     * Nilai sensitif seperti kata sandi tidak boleh masuk ke snapshot.
     *
     * @return array<int, array{field: string, old: string, new: string}>
     */
    public function changedFields(array $old, array $new, array $labels = []): array
    {
        $keys = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
        $changes = [];

        foreach ($keys as $key) {
            $before = (string) ($old[$key] ?? '');
            $after = (string) ($new[$key] ?? '');
            if ($before === $after) {
                continue;
            }

            $changes[] = [
                'field' => $labels[$key] ?? ucfirst(str_replace('_', ' ', (string) $key)),
                'old' => $before !== '' ? $before : '-',
                'new' => $after !== '' ? $after : '-',
            ];
        }

        return $changes;
    }

    public function describe(array $changes, string $prefix = ''): string
    {
        if ($changes === []) {
            return $prefix !== '' ? $prefix : 'Tidak ada perubahan yang tercatat.';
        }

        $visible = self::compactChanges($changes);
        $parts = array_map(fn (array $change) => sprintf(
            '%s diubah dari "%s" menjadi "%s"',
            $change['field'],
            $change['old'],
            $change['new']
        ), $visible);

        $remaining = count($changes) - count($visible);
        $suffix = $remaining > 0 ? sprintf(' (+%d perubahan lain)', $remaining) : '';

        return ($prefix !== '' ? $prefix.': ' : '').implode('; ', $parts).$suffix;
    }

    protected function areaFor(?string $subject): string
    {
        return match ($subject) {
            'article' => 'Artikel',
            'breaking_news' => 'Beranda',
            'user', 'account' => 'Pengguna',
            'ad' => 'Iklan',
            'channel' => 'Kategori',
            'tag' => 'Kata Kunci',
            'video', 'video_category' => 'Video',
            'auth' => 'Autentikasi',
            default => 'Panel Redaksi',
        };
    }

    protected function notify(ActivityLog $log, $user, array $options): void
    {
        if (($options['notify'] ?? true) === false) {
            return;
        }

        $targetId = null;
        if ($user && $user->isExternal()) {
            // Akun eksternal hanya menerima notifikasi atas ruangnya sendiri.
            $targetId = $user->id;
        } elseif (! empty($options['notify_user_id'])) {
            $targetId = (int) $options['notify_user_id'];
        }

        Notification::create([
            'user_id' => $targetId,
            'activity_log_id' => $log->id,
            'type' => $log->action,
            'title' => $this->titleFor($log->action),
            'message' => $log->description,
            'data' => [
                'actor' => $log->actor_name,
                'actor_role' => $log->actor_role,
                'area' => $this->areaFor($log->subject_type),
                'subject' => $log->subject_label,
                'action' => $this->titleFor($log->action),
                'url' => $this->urlFor($log),
                'changed_fields' => self::compactChanges($log->changed_fields ?: []),
                'changes_count' => count($log->changed_fields ?: []),
            ],
        ]);
    }

    /** Tautan cepat dari notifikasi ke halaman objek terkait. */
    private function urlFor(ActivityLog $log): ?string
    {
        if (! $log->subject_id) {
            return null;
        }

        $route = match ($log->subject_type) {
            'article' => 'admin.articles.index',
            'breaking_news' => 'admin.breaking-news.index',
            'video' => 'admin.videos.index',
            'ad' => 'admin.ads.index',
            'user' => 'admin.users.edit',
            default => null,
        };

        return $route && Route::has($route) ? route($route, $log->subject_id) : null;
    }
}
