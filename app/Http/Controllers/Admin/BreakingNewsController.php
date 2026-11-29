<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BreakingNews;
use App\Services\ActivityLogger;
use App\Services\UndoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BreakingNewsController extends Controller
{
    private const SORTS = ['order', 'title', 'newest'];

    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request)
    {
        $this->authorizeBreaking($request);

        $q = trim((string) $request->input('q', ''));
        $sort = (string) $request->input('sort', 'order');
        if (! in_array($sort, self::SORTS, true)) {
            $sort = 'order';
        }

        $query = BreakingNews::with('translations')
            ->when($q !== '', fn ($query) => $query->where(function ($query) use ($q) {
                $query->where('title', 'like', '%'.$q.'%')
                    ->orWhere('url', 'like', '%'.$q.'%');
            }));

        $items = match ($sort) {
            'title' => $query->orderBy('title')->orderBy('sort_order')->get(),
            'newest' => $query->orderByDesc('id')->get(),
            default => $query->ordered()->get(),
        };

        $total = BreakingNews::count();

        return view('admin.breaking-news.index', [
            'items' => $items,
            'itemPayload' => $items->map(fn (BreakingNews $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'url' => $item->url,
                'order' => (int) $item->sort_order,
                'translations' => collect(['en', 'zh'])->mapWithKeys(fn (string $locale) => [
                    $locale => [
                        'title' => (string) ($item->translations->firstWhere('locale', $locale)?->title ?? ''),
                        'is_ready' => (bool) ($item->translations->firstWhere('locale', $locale)?->is_ready ?? false),
                    ],
                ])->all(),
            ])->values()->all(),
            'total' => $total,
            'nextOrder' => $total + 1,
            'filterQ' => $q,
            'filterSort' => $sort,
            'sortOptions' => [
                ['value' => 'order', 'label' => 'Urutan tayang'],
                ['value' => 'title', 'label' => 'Judul A-Z'],
                ['value' => 'newest', 'label' => 'Terbaru ditambahkan'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeBreaking($request);

        $data = $this->validateItem($request);

        $item = DB::transaction(function () use ($data, $request) {
            $created = BreakingNews::create([
                'title' => trim($data['title']),
                'url' => trim($data['url']),
                'sort_order' => null,
            ]);
            $this->applyOrder($created, $data['sort_order'] ?? null);
            $this->syncTranslations($request, $created);

            return $created->fresh();
        });

        $position = (int) $item->sort_order;
        $log = $this->activity->log('breaking_news_set', 'Breaking News ditambahkan: "'.$item->title.'".', [
            'subject_type' => 'breaking_news',
            'subject_id' => $item->id,
            'subject_label' => $item->title,
            'new_values' => ['Title' => $item->title, 'Url' => $item->url, 'Urutan' => $position],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'created', [
            'message' => '"'.$item->title.'" masuk antrean Breaking News di urutan '.$position.'.',
        ]));
    }

    public function update(Request $request, BreakingNews $item)
    {
        $this->authorizeBreaking($request);

        $data = $this->validateItem($request);
        $before = [
            'Title' => (string) $item->title,
            'Url' => (string) $item->url,
            'Urutan' => (int) $item->sort_order,
        ];

        DB::transaction(function () use ($item, $data, $request) {
            $item->update([
                'title' => trim($data['title']),
                'url' => trim($data['url']),
            ]);
            $this->applyOrder($item, (int) ($data['sort_order'] ?? $item->sort_order));
            $this->syncTranslations($request, $item);
        });

        $item->refresh();
        $after = [
            'Title' => (string) $item->title,
            'Url' => (string) $item->url,
            'Urutan' => (int) $item->sort_order,
        ];
        $changes = $this->activity->changedFields($before, $after);
        $log = $this->activity->log('breaking_news_updated', $this->activity->describe($changes, 'Breaking News "'.$item->title.'" diperbarui'), [
            'subject_type' => 'breaking_news',
            'subject_id' => $item->id,
            'subject_label' => $item->title,
            'old_values' => $before,
            'new_values' => $after,
            'changed_fields' => $changes,
        ]);

        return back()->with('toast', $this->activity->toast($log, 'updated', [
            'message' => '"'.$item->title.'" diperbarui di urutan '.(int) $item->sort_order.'.',
        ]));
    }

    public function bulkDestroy(Request $request)
    {
        $this->authorizeBreaking($request);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ]);
        $ids = array_values(array_unique(array_filter(array_map('intval', $data['ids']))));
        $items = BreakingNews::whereIn('id', $ids)->get();

        if ($items->isEmpty()) {
            return back()->with('toast', [
                'type' => 'error',
                'area' => 'Beranda',
                'title' => 'Tidak ada Breaking News yang dihapus',
                'message' => 'Tidak ada item Breaking News yang boleh dihapus.',
            ]);
        }

        $token = app(UndoManager::class)->batch('breaking_news', $items->pluck('id')->all(), $this->orderSnapshot($items));
        BreakingNews::whereIn('id', $ids)->delete();
        $this->compactOrders();

        $count = $items->count();
        $log = $this->activity->log('breaking_news_bulk_deleted', $count.' Breaking News dihapus.', [
            'subject_type' => 'breaking_news',
            'subject_label' => 'Breaking News',
            'old_values' => ['Judul' => $items->pluck('title')->take(5)->implode(', ')],
            'new_values' => ['Jumlah dihapus' => $count],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => $count.' Breaking News berhasil dihapus dari antrean.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan '.$count.' Breaking News',
        ]));
    }

    public function destroy(Request $request, BreakingNews $item)
    {
        $this->authorizeBreaking($request);

        $title = (string) $item->title;
        $oldValues = [
            'Title' => $title,
            'Url' => (string) $item->url,
            'Urutan' => (int) $item->sort_order,
        ];
        $token = app(UndoManager::class)->batch('breaking_news', [$item->id], $this->orderSnapshot(collect([$item])));
        $item->delete();
        $this->compactOrders();

        $log = $this->activity->log('breaking_news_deleted', 'Breaking News "'.$title.'" dihapus.', [
            'subject_type' => 'breaking_news',
            'subject_id' => $item->id,
            'subject_label' => $title,
            'old_values' => $oldValues,
            'new_values' => ['Breaking News' => 'Tidak ada'],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => '"'.$title.'" dihapus dari antrean Breaking News.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan Breaking News',
        ]));
    }

    public function move(Request $request, BreakingNews $item)
    {
        $this->authorizeBreaking($request);

        $data = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $this->compactOrders();
        $ordered = BreakingNews::ordered()->get();
        $position = $ordered->search(fn (BreakingNews $other) => (int) $other->id === (int) $item->id);
        $target = $data['direction'] === 'up' ? $position - 1 : $position + 1;

        if ($position === false || ! $ordered->has($target)) {
            return back();
        }

        $other = $ordered->get($target);
        DB::transaction(function () use ($item, $other) {
            $current = (int) $item->sort_order;
            $neighbour = (int) $other->sort_order;
            $item->update(['sort_order' => $neighbour]);
            $other->update(['sort_order' => $current]);
        });

        $log = $this->activity->log('breaking_news_reordered', 'Urutan Breaking News diubah: "'.$item->title.'".', [
            'subject_type' => 'breaking_news',
            'subject_id' => $item->id,
            'subject_label' => $item->title,
            'new_values' => ['Urutan' => (int) $item->fresh()->sort_order],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'updated', [
            'message' => 'Urutan Breaking News diperbarui.',
        ]));
    }

    public function clear(Request $request)
    {
        $this->authorizeBreaking($request);

        $items = BreakingNews::ordered()->get();
        $count = $items->count();
        $token = app(UndoManager::class)->batch('breaking_news', $items->pluck('id')->all(), $this->orderSnapshot($items));
        BreakingNews::query()->delete();

        $log = $this->activity->log('breaking_news_cleared', 'Seluruh Breaking News dinonaktifkan.', [
            'subject_type' => 'breaking_news',
            'subject_label' => 'Breaking News',
            'old_values' => ['Jumlah item' => $count],
            'new_values' => ['Jumlah item' => 0],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => 'Seluruh Breaking News berhasil dikosongkan.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan '.$count.' Breaking News',
        ]));
    }

    /** Simpan urutan tayang sebelum penghapusan agar undo dapat memulihkannya. */
    private function orderSnapshot($items): array
    {
        return [
            'orders' => collect($items)->mapWithKeys(fn (BreakingNews $item) => [
                $item->id => (int) $item->sort_order,
            ])->all(),
        ];
    }

    private function authorizeBreaking(Request $request): void
    {
        abort_unless($request->user() && $request->user()->canManageBreakingNews(), 403, 'Akses Breaking News hanya untuk redaksi internal.');
    }

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255', 'regex:/\S/u'],
            'url' => [
                'required', 'string', 'max:2048', 'url',
                function ($attribute, $value, $fail) {
                    $scheme = strtolower((string) parse_url((string) $value, PHP_URL_SCHEME));
                    if (! in_array($scheme, ['http', 'https'], true)) {
                        $fail('URL harus menggunakan http:// atau https://.');
                    }
                },
            ],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'translations' => ['nullable', 'array'],
            'translations.en.title' => ['nullable', 'string', 'max:255'],
            'translations.zh.title' => ['nullable', 'string', 'max:255'],
            'translations.*.is_ready' => ['nullable', 'boolean'],
        ]);
    }

    private function syncTranslations(Request $request, BreakingNews $item): void
    {
        $payload = $request->input('translations');
        if (! is_array($payload)) return;

        foreach (['en', 'zh'] as $locale) {
            $translation = is_array($payload[$locale] ?? null) ? $payload[$locale] : [];
            $title = trim(strip_tags((string) ($translation['title'] ?? '')));

            if ($title === '') {
                $item->translations()->where('locale', $locale)->delete();
                continue;
            }

            $item->translations()->updateOrCreate(['locale' => $locale], [
                'title' => mb_substr($title, 0, 255),
                'is_ready' => (bool) ($translation['is_ready'] ?? false),
            ]);
        }
    }

    /** Simpan item pada posisi tertentu dan rapikan urutan menjadi 1..n. */
    private function applyOrder(BreakingNews $item, ?int $desired): int
    {
        $ids = BreakingNews::whereKeyNot($item->id)
            ->ordered()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $position = $desired === null
            ? count($ids) + 1
            : max(1, min($desired, count($ids) + 1));

        array_splice($ids, $position - 1, 0, (int) $item->id);

        foreach ($ids as $index => $id) {
            BreakingNews::whereKey($id)->update(['sort_order' => $index + 1]);
        }

        return $position;
    }

    private function compactOrders(): void
    {
        BreakingNews::ordered()
            ->get()
            ->each(fn (BreakingNews $item, int $index) => $item->update(['sort_order' => $index + 1]));
    }
}
