<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Author;
use App\Models\Channel;

class ArticleActivityDiff
{
    private const FIELDS = [
        'title' => 'Judul',
        'deck' => 'Deck',
        'excerpt' => 'Ringkasan',
        'keywords' => 'Kata kunci',
        'channel_id' => 'Kategori',
        'author_id' => 'Penulis',
        'status' => 'Status',
        'body' => 'Isi',
        'published_at' => 'Waktu terbit',
        'is_featured' => 'Fokus utama',
        'is_editors_pick' => 'Pilihan editor',
        'is_opinion' => 'Kolom opini',
        'show_in_lensa' => 'Lensa Kronika',
        'is_breaking' => 'Terkini',
        'tags' => 'Tag',
        'media' => 'Gambar',
    ];

    private const STATUS_LABELS = [
        'draft' => 'Draf',
        'review' => 'Review',
        'published' => 'Terbit',
        'archived' => 'Arsip',
    ];

    public function snapshot(Article $article): array
    {
        $article->loadMissing(['tags', 'media', 'channel', 'author']);

        return [
            'title' => (string) $article->title,
            'deck' => (string) $article->deck,
            'excerpt' => (string) $article->excerpt,
            'keywords' => (string) $article->keywords,
            'channel_id' => (string) $article->channel_id,
            'author_id' => (string) $article->author_id,
            'status' => (string) $article->status,
            'body' => (string) $article->body_text,
            'published_at' => $article->published_at?->format('Y-m-d H:i') ?? '',
            'is_featured' => $article->is_featured ? 'Ya' : 'Tidak',
            'is_editors_pick' => $article->is_editors_pick ? 'Ya' : 'Tidak',
            'is_opinion' => $article->is_opinion ? 'Ya' : 'Tidak',
            'show_in_lensa' => $article->show_in_lensa ? 'Ya' : 'Tidak',
            'is_breaking' => $article->is_breaking ? 'Ya' : 'Tidak',
            'tags' => $article->tags->pluck('name')->implode(', '),
            'media' => $article->media->where('type', 'image')->map(fn ($item) => trim($item->original_name.($item->is_cover ? ' (sampul)' : '')))->implode(' | '),
        ];
    }

    /**
     * @return array<int, array{field: string, old: string, new: string}>
     */
    public function compare(array $before, array $after): array
    {
        $changes = [];
        foreach (self::FIELDS as $key => $label) {
            $old = (string) ($before[$key] ?? '');
            $new = (string) ($after[$key] ?? '');
            if ($old === $new) {
                continue;
            }
            $changes[] = [
                'field' => $label,
                'old' => $this->display($key, $old),
                'new' => $this->display($key, $new),
            ];
        }

        return $changes;
    }

    public function describe(array $changes, string $prefix = ''): string
    {
        if ($changes === []) {
            return $prefix !== '' ? $prefix : 'Tidak ada perubahan yang tercatat.';
        }

        $visible = ActivityLogger::compactChanges($changes);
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

    public function displayValues(array $snapshot): array
    {
        $values = [];
        foreach ($snapshot as $key => $value) {
            $values[self::FIELDS[$key] ?? $key] = $this->display($key, (string) $value);
        }

        return $values;
    }

    private function display(string $key, string $value): string
    {
        if ($value === '') {
            return '-';
        }

        return match ($key) {
            'status' => self::STATUS_LABELS[$value] ?? ucfirst($value),
            'channel_id' => Channel::whereKey($value)->value('name') ?: $value,
            'author_id' => Author::whereKey($value)->value('name') ?: $value,
            'body' => mb_strimwidth(strip_tags($value), 0, 140, '…'),
            default => $value,
        };
    }
}
