<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Models\VideoCategory;

class VideoController extends Controller
{
    public function index()
    {
        $slug = request()->string('kategori')->toString();
        $videos = Video::active()
            ->when($slug !== '', fn ($query) => $query->whereHas('category', fn ($q) => $q->where('slug', $slug)))
            ->ordered()
            ->with('category')
            ->paginate(12)
            ->withQueryString();
        $categories = VideoCategory::active()->orderBy('sort_order')->get();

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
