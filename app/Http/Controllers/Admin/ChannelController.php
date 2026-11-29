<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Channel;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChannelController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:channels,name'],
        ]);

        $channel = Channel::create([
            'name' => trim($data['name']),
            'slug' => $this->uniqueSlug($data['name']),
            'sort_order' => (int) Channel::max('sort_order') + 1,
            'show_in_menu' => true,
            'is_active' => true,
            'is_default' => false,
        ]);

        $this->activity->log('channel_created', 'Kategori "'.$channel->name.'" ditambahkan.', [
            'subject_type' => 'channel',
            'subject_id' => $channel->id,
            'subject_label' => $channel->name,
            'new_values' => [
                'Nama' => $channel->name,
                'Slug' => $channel->slug,
                'Status' => 'Aktif',
            ],
            'notify' => false,
        ]);

        return response()->json([
            'id' => $channel->id,
            'name' => $channel->name,
            'slug' => $channel->slug,
            'is_default' => false,
        ], 201);
    }

    public function destroy(Channel $channel): JsonResponse
    {
        abort_if($channel->is_default, 422, 'Kategori default tidak dapat dihapus.');

        $fallback = Channel::where('is_default', true)->orderBy('sort_order')->first()
            ?? Channel::whereKeyNot($channel->id)->orderBy('sort_order')->first();

        abort_if(! $fallback, 422, 'Tidak ada kategori lain untuk menampung artikel.');

        $moved = Article::where('channel_id', $channel->id)->count();
        DB::transaction(function () use ($channel, $fallback) {
            Article::where('channel_id', $channel->id)->update(['channel_id' => $fallback->id]);
            $channel->delete();
        });
        $this->activity->log('channel_deleted', 'Kategori "'.$channel->name.'" dihapus'.($moved ? ' dan '.$moved.' artikel dipindahkan ke "'.$fallback->name.'"' : '').'.', [
            'subject_type' => 'channel',
            'subject_id' => $channel->id,
            'subject_label' => $channel->name,
            'old_values' => [
                'Nama' => $channel->name,
                'Slug' => $channel->slug,
                'Artikel terdampak' => (string) $moved,
            ],
            'notify' => false,
        ]);

        return response()->json([
            'deleted' => true,
            'fallback_id' => $fallback->id,
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $number = 2;

        while (Channel::where('slug', $slug)->exists()) {
            $slug = $base.'-'.($number++);
        }

        return $slug;
    }
}
