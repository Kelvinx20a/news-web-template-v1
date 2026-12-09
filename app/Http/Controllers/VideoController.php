<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Models\VideoCategory;
use App\Services\ContentCache;
use Illuminate\Support\Facades\Cache;

class VideoController extends Controller
{
    public function index()
    {
        $slug = request()->string('kategori')->toString();
        $query = Video::active()
            ->when($slug !== '', fn ($query) => $query->whereHas('category', fn ($q) => $q->where('slug', $slug)))
            ->ordered()
            ->with('category');
        $version = ContentCache::version(ContentCache::VIDEOS_VERSION);
        $videos = $slug === ''
            ? Cache::store('content')->remember("content:videos:v{$version}:index", now()->addMinutes(5), fn () => $query->get())
            : $query->get();
        $videos = new \Illuminate\Pagination\LengthAwarePaginator(
            $videos->forPage((int) request('page', 1), 12)->values(), $videos->count(), 12,
            (int) request('page', 1), ['path' => request()->url(), 'query' => request()->query()]
        );
        $categories = Cache::store('content')->remember("content:videos:v{$version}:categories", now()->addMinutes(5), fn () => VideoCategory::active()->orderBy('sort_order')->get());

        return view('videos.index', [
            'videos' => $videos,
            'categories' => $categories,
        ]);
    }

    public function show(Video $video)
    {
        abort_unless($video->is_active, 404);

        return view('videos.show', [
            'video' => $video->load('category'),
            'related' => Video::active()->whereKeyNot($video->id)->ordered()->take(4)->get(),
        ]);
    }
}
