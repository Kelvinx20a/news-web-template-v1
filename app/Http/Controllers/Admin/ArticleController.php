<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Author;
use App\Models\Channel;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use App\Services\ActivityLogger;
use App\Services\ArticleActivityDiff;
use App\Services\UndoManager;

class ArticleController extends Controller
{
    public function __construct(
        private ActivityLogger $activity,
        private ArticleActivityDiff $diff,
    ) {
    }
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Article::with(['channel', 'author', 'media'])->visibleTo($user)->latest('updated_at');
        $query->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'));
        $query->when($request->filled('channel_id'), fn ($q) => $q->where('channel_id', $request->channel_id));
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));
        return view('admin.articles.index', [
            'articles' => $query->paginate(20)->withQueryString(),
            'channels' => Channel::orderBy('name')->get(),
            'authors' => $this->assignableAuthors($user),
            'tags' => \App\Models\Tag::orderBy('name')->get(),
            'statusOptions' => $this->statusOptions($request),
            'canManageStatus' => $this->canManageStatus($request),
            'canManageChannels' => $user->canManageGlobalContent(),
            'canManageEditorialFlags' => $user->canManageGlobalContent(),
            'canDeleteArticles' => $user->canDeleteArticles(),
            'translationsByArticle' => \App\Models\ArticleTranslation::whereIn('article_id', $query->pluck('id'))
                ->get()->groupBy('article_id'),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('create', Article::class);
        $user = $request->user();

        return view('admin.articles.form', [
            'article' => new Article,
            'channels' => Channel::orderBy('name')->get(),
            'authors' => $this->assignableAuthors($user),
            'statusOptions' => $this->statusOptions($request),
            'canManageStatus' => $this->canManageStatus($request),
            'canManageChannels' => $user->canManageGlobalContent(),
            'canManageEditorialFlags' => $user->canManageGlobalContent(),
            'translations' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Article::class);
        $user = $request->user();
        $data = $this->validated($request);
        $status = $this->resolveStatus($request) ?? 'draft';
        if (! $user->isInternal() || $user->isAuthor()) {
            if ($user->author) {
                $data['author_id'] = $user->author->id;
            }
        }
        $data['owner_id'] = $this->resolveOwnerId($user, (int) $data['author_id']);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['status'] = $status;
        if ($status === 'published') {
            $data['published_at'] = now();
            $data['published_by_id'] = $user->id;
        }
        $data['body'] = $this->sanitizeBody($data['body']);
        $data['body_text'] = strip_tags($data['body']);
        $data['read_minutes'] = max(1, (int) ceil(str_word_count($data['body_text']) / 200));
        $data = array_merge($data, $this->editorialFlags($request));
        $article = Article::create($data);
        $this->syncMedia($request, $article);
        $this->syncTranslations($request, $article);
        $log = $this->activity->log('article_created', 'Artikel "'.$article->title.'" dibuat dengan status '.$this->statusLabel($status).'.', [
            'subject_type' => 'article',
            'subject_id' => $article->id,
            'subject_label' => $article->title,
            'new_values' => $this->diff->displayValues($this->diff->snapshot($article)),
            'notify_user_id' => $article->owner_id,
        ]);

        return redirect()->route('admin.articles.index')->with('toast', $this->activity->toast($log, $status));
    }

    public function edit(Request $request, Article $article)
    {
        $this->authorize('update', $article);
        $user = $request->user();

        return view('admin.articles.form', [
            'article' => $article,
            'channels' => Channel::orderBy('name')->get(),
            'authors' => $this->assignableAuthors($user),
            'statusOptions' => $this->statusOptions($request),
            'canManageStatus' => $this->canManageStatus($request),
            'canManageChannels' => $user->canManageGlobalContent(),
            'canManageEditorialFlags' => $user->canManageGlobalContent(),
            'translations' => $article->translations()->get()->keyBy('locale'),
        ]);
    }

    public function update(Request $request, Article $article)
    {
        $this->authorize('update', $article);
        $user = $request->user();
        $data = $this->validated($request);
        $status = $this->resolveStatus($request, $article);
        if (! $user->isInternal() || $user->isAuthor()) {
            if ($user->author) {
                $data['author_id'] = $user->author->id;
            }
        }
        $data['owner_id'] = $this->resolveOwnerId($user, (int) $data['author_id'], $article);
        if ($status !== null) {
            $data['status'] = $status;
            if ($status === 'published') {
                $data['published_at'] = $article->published_at ?? now();
                $data['published_by_id'] = $user->id;
            }
            if ($status === 'draft') {
                $data['published_at'] = null;
            }
        }
        $data['body'] = $this->sanitizeBody($data['body']);
        $data['body_text'] = strip_tags($data['body']);
        $data['read_minutes'] = max(1, (int) ceil(str_word_count($data['body_text']) / 200));
        $before = $this->diff->snapshot($article);
        $data = array_merge($data, $this->editorialFlags($request));
        $article->update($data);
        $this->syncMedia($request, $article);
        $this->syncTranslations($request, $article);
        $after = $this->diff->snapshot($article->refresh());
        $changes = $this->diff->compare($before, $after);
        $log = $this->activity->log('article_updated', $this->diff->describe($changes, 'Artikel "'.$article->title.'" diperbarui'), [
            'subject_type' => 'article',
            'subject_id' => $article->id,
            'subject_label' => $article->title,
            'old_values' => $this->diff->displayValues($before),
            'new_values' => $this->diff->displayValues($after),
            'changed_fields' => $changes,
            'notify_user_id' => $article->owner_id,
        ]);

        return redirect()->route('admin.articles.index')->with('toast', $this->activity->toast($log, $status ?? $article->status));
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ]);

        return $this->deleteArticles($request, $data['ids'], 'Bulk');
    }

    public function clear(Request $request)
    {
        return $this->deleteArticles($request, Article::visibleTo($request->user())->pluck('id')->all(), 'Clear');
    }

    public function destroy(Article $article)
    {
        $this->authorize('delete', $article);
        $title = $article->title;
        $oldValues = $this->diff->displayValues($this->diff->snapshot($article));
        $token = app(UndoManager::class)->batch('article', [$article->id]);
        $article->delete();
        $log = $this->activity->log('article_deleted', 'Artikel "'.$title.'" dipindahkan ke sampah.', [
            'subject_type' => 'article',
            'subject_id' => $article->id,
            'subject_label' => $title,
            'old_values' => $oldValues,
            'notify_user_id' => $article->owner_id,
        ]);
        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => $title.' dipindahkan ke sampah.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan artikel',
        ]));
    }

    /**
     * Hapus banyak artikel sekaligus (atau kosongkan daftar) dalam satu batch undo.
     */
    private function deleteArticles(Request $request, array $ids, string $mode)
    {
        $user = $request->user();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $articles = Article::visibleTo($user)
            ->whereIn('id', $ids)
            ->get()
            ->filter(fn (Article $article) => $user->can('delete', $article))
            ->values();

        if ($articles->isEmpty()) {
            return back()->with('toast', [
                'type' => 'error',
                'area' => 'Artikel',
                'title' => 'Tidak ada artikel yang dihapus',
                'message' => 'Tidak ada artikel yang boleh Anda hapus.',
            ]);
        }

        $deletedIds = $articles->pluck('id')->all();
        $count = $articles->count();
        $titles = $articles->pluck('title')->take(5)->implode(', ');
        $token = app(UndoManager::class)->batch('article', $deletedIds);
        Article::whereIn('id', $deletedIds)->delete();

        $description = $mode === 'Clear'
            ? 'Seluruh '.$count.' artikel dipindahkan ke sampah.'
            : $count.' artikel dipindahkan ke sampah.';
        $log = $this->activity->log('article_bulk_deleted', $description, [
            'subject_type' => 'article',
            'subject_label' => 'Beberapa artikel',
            'old_values' => ['Judul' => $titles.($count > 5 ? ' …' : '')],
            'new_values' => ['Jumlah dihapus' => $count],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => $count.' artikel berhasil dipindahkan ke sampah.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan '.$count.' artikel',
        ]));
    }

    public function restore(Article $article)
    {
        $this->authorize('restore', $article);
        $article->restore();
        $log = $this->activity->log('article_restored', 'Artikel "'.$article->title.'" dipulihkan dari sampah.', [
            'subject_type' => 'article',
            'subject_id' => $article->id,
            'subject_label' => $article->title,
            'notify_user_id' => $article->owner_id,
        ]);
        return back()->with('toast', $this->activity->toast($log, 'restored', [
            'message' => $article->title,
        ]));
    }

    public function transition(Request $request, Article $article, string $status)
    {
        $user = $request->user();
        $this->authorize('update', $article);
        abort_unless(in_array($status, $user->allowedArticleStatuses(), true), 403, 'Anda tidak berhak memakai status ini.');

        $previous = $article->status;
        $article->update([
            'status' => $status,
            'published_at' => $status === 'published' ? ($article->published_at ?? now()) : ($status === 'draft' ? null : $article->published_at),
            'published_by_id' => $status === 'published' ? $user->id : $article->published_by_id,
        ]);
        $changes = [[
            'field' => 'Status',
            'old' => $this->statusLabel($previous),
            'new' => $this->statusLabel($status),
        ]];
        $log = $this->activity->log('article_status', 'Status artikel "'.$article->title.'" diubah dari '.$this->statusLabel($previous).' menjadi '.$this->statusLabel($status).'.', [
            'subject_type' => 'article',
            'subject_id' => $article->id,
            'subject_label' => $article->title,
            'old_values' => ['Status' => $this->statusLabel($previous)],
            'new_values' => ['Status' => $this->statusLabel($status)],
            'changed_fields' => $changes,
            'notify_user_id' => $article->owner_id,
        ]);

        return back()->with('toast', $this->activity->toast($log, $status, [
            'message' => $article->title,
        ]));
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'draft' => 'Draf',
            'review' => 'Review',
            'published' => 'Terbit',
            'archived' => 'Arsip',
            default => ucfirst($status),
        };
    }

    private function allowedStatuses(Request $request): array
    {
        return $request->user()->allowedArticleStatuses();
    }

    private function canManageStatus(Request $request): bool
    {
        return $this->allowedStatuses($request) !== [];
    }

    private function statusOptions(Request $request): array
    {
        $labels = [
            'draft' => 'Draf',
            'review' => 'Review',
            'published' => 'Terbitkan',
            'archived' => 'Arsipkan',
        ];
        $hints = [
            'draft' => 'Simpan sebagai draf. Belum tampil di situs.',
            'review' => 'Kirim ke editor untuk ditinjau.',
            'published' => $request->user()->isAuthor()
                ? 'Terbitkan langsung tanpa perlu review.'
                : 'Terbitkan sekarang dan tampilkan di situs.',
            'archived' => 'Arsipkan artikel ini.',
        ];
        $actions = [
            'draft' => 'Simpan Draf',
            'review' => 'Kirim ke Review',
            'published' => 'Terbitkan',
            'archived' => 'Arsipkan',
        ];

        return array_map(fn ($status) => [
            'value' => $status,
            'label' => $labels[$status],
            'hint' => $hints[$status],
            'action' => $actions[$status],
        ], $this->allowedStatuses($request));
    }

    private function resolveStatus(Request $request, ?Article $article = null): ?string
    {
        $allowed = $this->allowedStatuses($request);
        if ($allowed === []) return null;

        $status = $request->input('status');
        if (in_array($status, $allowed, true)) return $status;

        return $article && in_array($article->status, $allowed, true) ? $article->status : 'draft';
    }

    private function editorialFlags(Request $request): array
    {
        if (! $request->user()->canManageGlobalContent()) return [];

        $flags = [];
        foreach (['is_featured', 'is_editors_pick', 'is_opinion', 'show_in_lensa'] as $flag) {
            if ($request->has($flag)) {
                $flags[$flag] = $request->boolean($flag);
            }
        }

        return $flags;
    }

    private function syncTranslations(Request $request, Article $article): void
    {
        $payload = $request->input('translations');
        if (! is_array($payload)) return;

        foreach (['en', 'zh'] as $locale) {
            $item = is_array($payload[$locale] ?? null) ? $payload[$locale] : [];
            $title = trim(strip_tags((string) ($item['title'] ?? '')));

            if ($title === '') {
                $article->translations()->where('locale', $locale)->delete();
                continue;
            }

            $body = $this->sanitizeBody((string) ($item['body'] ?? ''));
            $article->translations()->updateOrCreate(['locale' => $locale], [
                'title' => mb_substr($title, 0, 160),
                'deck' => $this->cleanTranslationText($item['deck'] ?? '', 300),
                'excerpt' => $this->cleanTranslationText($item['excerpt'] ?? '', 300),
                'body' => $body,
                'body_text' => strip_tags($body),
                'is_ready' => ! empty($item['is_ready']),
            ]);
        }
    }

    private function cleanTranslationText(mixed $value, int $limit): string
    {
        return mb_substr(trim(strip_tags((string) $value)), 0, $limit);
    }

    private function syncMedia(Request $request, Article $article): void
    {
        $payload = $this->decodeMediaPayload($request);
        $files = $request->file('media', []);
        if ($files instanceof UploadedFile) $files = [$files];
        $files = array_values(array_filter(is_array($files) ? $files : [], fn ($file) => $file instanceof UploadedFile));

        if ($payload !== null) {
            $this->syncPayloadMedia($article, $payload, $files);
        } else {
            if ($request->boolean('remove_image') && $files === []) {
                $this->deleteArticleMedia($article);
            }
            foreach ($files as $file) {
                $this->storeMediaFile($file, $article, [], ! $article->media()->where('is_cover', true)->exists());
            }
        }

        $this->normalizeCover($article);
        $article->update(['image_url' => $article->coverMedia()->first()?->url]);
    }

    private function syncPayloadMedia(Article $article, array $payload, array $files): void
    {
        $existing = collect($payload['existing'] ?? [])->mapWithKeys(function ($item) {
            $id = (int) ($item['id'] ?? 0);

            return $id > 0 ? [$id => $item] : [];
        });
        $keepIds = $existing->keys()->all();
        // Media video lama tidak dihapus lewat editor artikel; sudah dipindahkan
        // ke modul Video dan sengaja disimpan sebagai arsip.
        $removals = $article->media()
            ->where('type', 'image')
            ->when($keepIds !== [], fn ($query) => $query->whereNotIn('id', $keepIds))
            ->get();

        foreach ($removals as $media) {
            $this->deleteMediaFile($media);
        }
        if ($removals->isNotEmpty()) {
            $article->media()->whereIn('id', $removals->pluck('id'))->delete();
        }

        foreach ($existing as $id => $item) {
            $media = $article->media()->where('type', 'image')->find($id);
            if (! $media) continue;
            $caption = $this->cleanCaption($item['caption'] ?? $media->caption);
            $media->update([
                'caption' => $caption,
                'alt' => $caption,
                'is_cover' => ! empty($item['is_cover']),
                'sort_order' => $this->cleanSortOrder($item['sort_order'] ?? $media->sort_order),
            ]);
        }

        $fileIndex = 0;
        foreach (collect($payload['new'] ?? [])->values() as $item) {
            $file = $files[$fileIndex++] ?? null;
            if ($file) {
                $this->storeMediaFile($file, $article, is_array($item) ? $item : []);
            }
        }
    }

    private function storeMediaFile(UploadedFile $file, Article $article, array $meta = [], bool $forceCover = false): Media
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType();
        $caption = $this->cleanCaption($meta['caption'] ?? '');
        $path = $file->store('media', 'public');

        return $article->media()->create([
            'user_id' => auth()->id(),
            'type' => 'image',
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'size_bytes' => $file->getSize(),
            'alt' => $caption,
            'caption' => $caption,
            'is_cover' => (bool) ($meta['is_cover'] ?? $forceCover),
            'sort_order' => $this->cleanSortOrder($meta['sort_order'] ?? 0),
        ]);
    }

    private function normalizeCover(Article $article): void
    {
        $images = $article->media()->where('type', 'image');
        $cover = (clone $images)->where('is_cover', true)->orderBy('sort_order')->orderBy('id')->first();
        if (! $cover) {
            $cover = (clone $images)->orderBy('sort_order')->orderBy('id')->first();
            if (! $cover) return;
            $cover->update(['is_cover' => true]);
        }

        (clone $images)->whereKeyNot($cover->id)->update(['is_cover' => false]);
    }

    private function deleteArticleMedia(Article $article): void
    {
        foreach ($article->media()->where('type', 'image')->get() as $media) {
            $this->deleteMediaFile($media);
        }
        $article->media()->where('type', 'image')->delete();
    }

    private function deleteMediaFile(Media $media): void
    {
        Storage::disk($media->disk ?: 'public')->delete($media->path);
        $media->delete();
    }

    private function decodeMediaPayload(Request $request): ?array
    {
        $raw = $request->input('media_payload');
        if (! is_string($raw) || $raw === '') return null;

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function cleanCaption(mixed $value): string
    {
        return mb_substr(trim(strip_tags((string) $value)), 0, 255);
    }

    private function cleanSortOrder(mixed $value): int
    {
        return max(0, min(65535, (int) $value));
    }

    private function validated(Request $request): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:160'],
            'channel_id' => ['required', 'exists:channels,id'],
            'author_id' => ['required', 'exists:authors,id'],
            'deck' => ['nullable', 'string', 'max:300'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'image_caption' => ['nullable', 'string', 'max:255'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string'],
            'media' => ['nullable', 'array', 'max:20'],
            'media.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:102400'],
            'media_payload' => ['nullable', 'string'],
            'remove_image' => ['nullable', 'boolean'],
            'translations' => ['nullable', 'array'],
        ];
        foreach (['en', 'zh'] as $locale) {
            $rules["translations.$locale"] = ['nullable', 'array'];
            $rules["translations.$locale.title"] = ['nullable', 'string', 'max:160'];
            $rules["translations.$locale.deck"] = ['nullable', 'string', 'max:300'];
            $rules["translations.$locale.excerpt"] = ['nullable', 'string', 'max:300'];
            $rules["translations.$locale.body"] = ['nullable', 'string'];
            $rules["translations.$locale.is_ready"] = ['nullable', 'boolean'];
        }
        if ($request->user()->canManageGlobalContent()) {
            foreach (['is_featured', 'is_editors_pick', 'is_opinion', 'show_in_lensa'] as $flag) {
                $rules[$flag] = ['nullable', 'boolean'];
            }
        }
        $allowed = $this->allowedStatuses($request);
        if ($allowed !== []) $rules['status'] = ['required', Rule::in($allowed)];

        $data = $request->validate($rules);
        unset($data['media'], $data['media_payload'], $data['remove_image'], $data['translations']);

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title); $slug = $base; $number = 2;
        while (Article::where('slug', $slug)->exists()) $slug = $base.'-'.($number++);
        return $slug;
    }

    private function sanitizeBody(string $body): string
    {
        $body = preg_replace('/<(script|style|iframe|object|embed|form)\b[^>]*>.*?<\/\1>/is', '', $body) ?? '';
        $body = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $body) ?? $body;
        $body = preg_replace('/(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1="#"', $body) ?? $body;
        return strip_tags($body, '<p><br><strong><b><em><i><u><s><h2><h3><h4><ul><ol><li><blockquote><a><img><figure><figcaption><pre><code><table><thead><tbody><tr><th><td>');
    }

    private function assignableAuthors(User $user)
    {
        $query = Author::with('user')->orderBy('name');

        if ($user->isExternal() || $user->isAuthor()) {
            $query->where('user_id', $user->id);
        }

        return $query->get();
    }

    private function resolveOwnerId(User $user, int $authorId, ?Article $article = null): ?int
    {
        if (! $user->isInternal() || $user->isAuthor()) {
            return $user->id;
        }

        if ($user->isAdmin() || $user->isEditor()) {
            if ($article && (int) $article->author_id === $authorId && $article->owner_id) {
                return (int) $article->owner_id;
            }

            return Author::whereKey($authorId)->value('user_id');
        }

        return $article?->owner_id;
    }
}
