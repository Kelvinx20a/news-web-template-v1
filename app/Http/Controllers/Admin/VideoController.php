<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Models\VideoCategory;
use App\Services\ActivityLogger;
use App\Services\UndoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VideoController extends Controller
{
    public function __construct(
        private ActivityLogger $activity,
        private UndoManager $undo,
    ) {
    }

    public function index(Request $request)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $q = trim((string) $request->input('q', ''));
        $filterCategory = (string) $request->input('category', '');
        $filterActive = (string) $request->input('active', '');

        $query = Video::with(['category', 'translations'])
            ->when($q !== '', fn ($builder) => $builder->where(function ($builder) use ($q) {
                $builder->where('title', 'like', '%'.$q.'%')
                    ->orWhere('description', 'like', '%'.$q.'%');
            }))
            ->when($filterCategory !== '', fn ($builder) => $builder->where('video_category_id', (int) $filterCategory))
            ->when($filterActive === '1', fn ($builder) => $builder->where('is_active', true))
            ->when($filterActive === '0', fn ($builder) => $builder->where('is_active', false))
            ->ordered();

        $videos = $query->paginate(15)->withQueryString();
        $initialVideo = $request->filled('edit') ? Video::with('translations')->find((int) $request->input('edit')) : null;

        return view('admin.videos.index', [
            'videos' => $videos,
            'categories' => VideoCategory::orderBy('sort_order')->get(),
            'videoPayload' => $videos->getCollection()->map(fn (Video $video) => [
                'id' => $video->id,
                'title' => $video->title,
                'video_category_id' => (string) $video->video_category_id,
                'youtube' => $video->youtube_url ?: $video->youtube_id,
                'description' => $video->description,
                'translations' => collect(['en', 'zh'])->mapWithKeys(fn (string $locale) => [
                    $locale => [
                        'description' => (string) ($video->translations->firstWhere('locale', $locale)?->description ?? ''),
                        'is_ready' => (bool) ($video->translations->firstWhere('locale', $locale)?->is_ready ?? false),
                    ],
                ])->all(),
                'sort_order' => $video->sort_order,
                'published_at' => $video->published_at?->format('Y-m-d\TH:i') ?? '',
                'is_active' => (bool) $video->is_active,
            ])->values()->all(),
            'initialEdit' => $initialVideo ? [
                'id' => $initialVideo->id, 'title' => $initialVideo->title,
                'video_category_id' => (string) $initialVideo->video_category_id,
                'youtube' => $initialVideo->youtube_url ?: $initialVideo->youtube_id,
                'description' => $initialVideo->description,
                'translations' => collect(['en', 'zh'])->mapWithKeys(fn (string $locale) => [$locale => [
                    'description' => (string) ($initialVideo->translations->firstWhere('locale', $locale)?->description ?? ''),
                    'is_ready' => (bool) ($initialVideo->translations->firstWhere('locale', $locale)?->is_ready ?? false),
                ]])->all(), 'sort_order' => $initialVideo->sort_order,
                'published_at' => $initialVideo->published_at?->format('Y-m-d\\TH:i') ?? '',
                'is_active' => (bool) $initialVideo->is_active,
            ] : null,
            'q' => $q,
            'filterCategory' => $filterCategory,
            'filterActive' => $filterActive,
            'stats' => [
                'total' => Video::count(),
                'active' => Video::where('is_active', true)->count(),
                'inactive' => Video::where('is_active', false)->count(),
                'categories' => VideoCategory::count(),
            ],
            'ids' => $videos->pluck('id')->all(),
            'total' => Video::count(),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()?->isInternal(), 403);

        return redirect()->route('admin.videos.index', ['create' => 1]);
    }

    public function storeVideo(Request $request)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $data = $this->validateVideo($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['published_at'] = ! empty($data['published_at']) ? $data['published_at'] : now();

        $video = Video::create($data);
        $this->syncTranslations($request, $video);

        $log = $this->activity->log('video_created', 'Video "'.$video->title.'" ditambahkan.', [
            'subject_type' => 'video',
            'subject_id' => $video->id,
            'subject_label' => $video->title,
            'new_values' => $this->videoValues($video),
        ]);

        return redirect()->route('admin.videos.index')
            ->with('toast', $this->activity->toast($log, 'created'));
    }

    public function edit(Request $request, Video $video)
    {
        abort_unless($request->user()?->isInternal(), 403);

        return redirect()->route('admin.videos.index', ['edit' => $video->id]);
    }

    public function updateVideo(Request $request, Video $video)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $data = $this->validateVideo($request);
        $before = $this->videoValues($video);
        $data['slug'] = $video->slug;
        $data['published_at'] = ! empty($data['published_at']) ? $data['published_at'] : $video->published_at;

        $video->update($data);
        $this->syncTranslations($request, $video);
        $video->refresh();
        $changes = $this->activity->changedFields($before, $this->videoValues($video));

        $log = $this->activity->log('video_updated', $this->activity->describe($changes, 'Video "'.$video->title.'" diperbarui'), [
            'subject_type' => 'video',
            'subject_id' => $video->id,
            'subject_label' => $video->title,
            'old_values' => $before,
            'new_values' => $this->videoValues($video),
            'changed_fields' => $changes,
        ]);

        return redirect()->route('admin.videos.index')
            ->with('toast', $this->activity->toast($log, 'updated'));
    }

    public function bulkDestroy(Request $request)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:videos,id'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $titles = Video::whereIn('id', $ids)->pluck('title')->all();

        Video::whereIn('id', $ids)->delete();
        $token = $this->undo->batch('video', $ids, ['titles' => $titles]);

        $log = $this->activity->log('video_bulk_deleted', count($ids).' video dipindahkan ke sampah.', [
            'subject_type' => 'video',
            'subject_label' => 'Video',
            'old_values' => ['Video' => implode(', ', $titles)],
            'new_values' => ['Jumlah di sampah' => count($ids)],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => count($ids).' video dipindahkan ke sampah.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan '.count($ids).' video',
        ]));
    }

    public function clear(Request $request)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $ids = Video::pluck('id')->all();
        $titles = Video::pluck('title')->all();
        if ($ids !== []) {
            Video::query()->delete();
        }
        $token = $ids !== [] ? $this->undo->batch('video', $ids, ['titles' => $titles]) : null;

        $log = $this->activity->log('video_bulk_deleted', count($ids).' video dikosongkan dari daftar.', [
            'subject_type' => 'video',
            'subject_label' => 'Video',
            'old_values' => ['Jumlah video' => count($ids)],
            'new_values' => ['Jumlah video' => 0],
        ]);

        $extra = ['message' => count($ids).' video dipindahkan ke sampah.'];
        if ($token !== null) {
            $extra['undo_action'] = route('admin.undo.restore', $token);
            $extra['undo_label'] = 'Pulihkan '.count($ids).' video';
        }

        return back()->with('toast', $this->activity->toast($log, 'deleted', $extra));
    }

    public function destroyVideo(Request $request, Video $video)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $title = $video->title;
        $before = $this->videoValues($video);
        $video->delete();
        $token = $this->undo->batch('video', [$video->id], ['titles' => [$title]]);

        $log = $this->activity->log('video_deleted', 'Video "'.$title.'" dipindahkan ke sampah.', [
            'subject_type' => 'video',
            'subject_id' => $video->id,
            'subject_label' => $title,
            'old_values' => $before,
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => $title.' dipindahkan ke sampah.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan 1 video',
        ]));
    }

    public function storeCategory(Request $request)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $data = $this->validateCategory($request);
        $data['slug'] = $this->uniqueSlug($data['name'], VideoCategory::class);
        $data['is_default'] = false;
        $category = VideoCategory::create($data);

        $log = $this->activity->log('video_category_created', 'Kategori video "'.$category->name.'" ditambahkan.', [
            'subject_type' => 'video_category',
            'subject_id' => $category->id,
            'subject_label' => $category->name,
            'new_values' => $this->categoryValues($category),
        ]);
        $toast = $this->activity->toast($log, 'created');

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'toast' => $toast,
            ], 201);
        }

        return back()->with('toast', $toast);
    }

    public function updateCategory(Request $request, VideoCategory $videoCategory)
    {
        abort_unless($request->user()?->isInternal(), 403);

        $data = $this->validateCategory($request, $videoCategory->id);
        $before = $this->categoryValues($videoCategory);
        $videoCategory->update($data);
        $changes = $this->activity->changedFields($before, $this->categoryValues($videoCategory->refresh()));

        $log = $this->activity->log('video_category_updated', $this->activity->describe($changes, 'Kategori video "'.$videoCategory->name.'" diperbarui'), [
            'subject_type' => 'video_category',
            'subject_id' => $videoCategory->id,
            'subject_label' => $videoCategory->name,
            'old_values' => $before,
            'new_values' => $this->categoryValues($videoCategory),
            'changed_fields' => $changes,
        ]);

        return back()->with('toast', $this->activity->toast($log, 'updated'));
    }

    public function destroyCategory(Request $request, VideoCategory $videoCategory)
    {
        abort_unless($request->user()?->isInternal(), 403);
        abort_if($videoCategory->is_default, 422, 'Kategori default tidak dapat dihapus.');

        $fallback = VideoCategory::default()->orderBy('sort_order')->first()
            ?? VideoCategory::whereKeyNot($videoCategory->id)->orderBy('sort_order')->first();

        abort_if(! $fallback, 422, 'Tidak ada kategori lain untuk menampung video.');

        $name = $videoCategory->name;
        $moved = Video::where('video_category_id', $videoCategory->id)->count();
        DB::transaction(function () use ($videoCategory, $fallback) {
            Video::where('video_category_id', $videoCategory->id)->update(['video_category_id' => $fallback->id]);
            $videoCategory->delete();
        });

        $log = $this->activity->log('video_category_deleted', 'Kategori video "'.$name.'" dihapus'.($moved ? ' dan '.$moved.' video dipindahkan ke "'.$fallback->name.'"' : '').'.', [
            'subject_type' => 'video_category',
            'subject_id' => $videoCategory->id,
            'subject_label' => $name,
            'old_values' => ['Nama' => $name, 'Video terdampak' => (string) $moved],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'fallback_id' => $fallback->id,
                'toast' => $this->activity->toast($log, 'deleted'),
            ]);
        }

        return back()->with('toast', $this->activity->toast($log, 'deleted'));
    }

    private function validateVideo(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'video_category_id' => ['required', 'exists:video_categories,id'],
            'youtube_url' => ['nullable', 'string', 'max:255'],
            'youtube_id' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'translations' => ['nullable', 'array'],
            'translations.en.description' => ['nullable', 'string', 'max:2000'],
            'translations.zh.description' => ['nullable', 'string', 'max:2000'],
            'translations.*.is_ready' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $raw = ($data['youtube_url'] ?? null) ?: (($data['youtube_id'] ?? null) ?: $request->input('youtube'));
        $youtubeId = $this->youtubeId((string) $raw);
        if ($youtubeId === null) {
            throw ValidationException::withMessages([
                'youtube_url' => 'Link YouTube tidak dikenali. Gunakan watch, youtu.be, embed, shorts, atau ID 11 karakter.',
            ]);
        }

        $data['source_type'] = Video::SOURCE_YOUTUBE;
        $data['youtube_id'] = $youtubeId;
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        unset($data['youtube_url'], $data['translations']);

        return $data;
    }

    private function syncTranslations(Request $request, Video $video): void
    {
        $payload = $request->input('translations');
        if (! is_array($payload)) return;

        foreach (['en', 'zh'] as $locale) {
            $item = is_array($payload[$locale] ?? null) ? $payload[$locale] : [];
            $description = trim(strip_tags((string) ($item['description'] ?? '')));

            if ($description === '') {
                $video->translations()->where('locale', $locale)->delete();
                continue;
            }

            $video->translations()->updateOrCreate(['locale' => $locale], [
                'description' => mb_substr($description, 0, 2000),
                'is_ready' => (bool) ($item['is_ready'] ?? false),
            ]);
        }
    }

    private function validateCategory(Request $request, ?int $ignoreId = null): array
    {
        $nameRule = Rule::unique('video_categories', 'name');
        if ($ignoreId) {
            $nameRule->ignore($ignoreId);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', $nameRule],
            'color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $data['color'] = ($data['color'] ?? null) ?: null;

        return $data;
    }

    private function youtubeId(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
            return $value;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $value, $matches)) {
            return $matches[1];
        }

        return null;
    }

    private function uniqueSlug(string $name, string $model = Video::class): string
    {
        $base = Str::slug($name) ?: 'video';
        $slug = $base;
        $number = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$number++;
        }

        return $slug;
    }

    private function videoValues(Video $video): array
    {
        return [
            'Judul' => $video->title,
            'Kategori' => $video->category?->name ?: '-',
            'Sumber' => 'YouTube',
            'YouTube' => $video->youtube_url ?: '-',
            'Status' => $video->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }

    private function categoryValues(VideoCategory $category): array
    {
        return [
            'Nama' => $category->name,
            'Warna' => $category->color ?: '-',
            'Urutan' => (string) $category->sort_order,
            'Status' => $category->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}
