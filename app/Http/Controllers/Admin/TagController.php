<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:tags,name'],
        ]);

        $tag = Tag::create([
            'name' => trim($data['name']),
            'slug' => $this->uniqueSlug($data['name']),
        ]);
        $this->activity->log('tag_created', 'Kata kunci "'.$tag->name.'" ditambahkan.', [
            'subject_type' => 'tag',
            'subject_id' => $tag->id,
            'subject_label' => $tag->name,
            'new_values' => ['Nama' => $tag->name, 'Slug' => $tag->slug],
            'notify' => false,
        ]);

        return response()->json(['id' => $tag->id, 'name' => $tag->name]);
    }

    public function destroy(Tag $tag)
    {
        $name = $tag->name;
        $slug = $tag->slug;
        $used = $tag->articles()->count();
        $tag->articles()->detach();
        $tag->delete();
        $this->activity->log('tag_deleted', 'Kata kunci "'.$name.'" dihapus'.($used ? ' dari '.$used.' artikel' : '').'.', [
            'subject_type' => 'tag',
            'subject_id' => $tag->id,
            'subject_label' => $name,
            'old_values' => ['Nama' => $name, 'Slug' => $slug, 'Artikel terdampak' => (string) $used],
            'notify' => false,
        ]);

        return response()->json(['deleted' => true]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kata-kunci';
        $slug = $base;
        $number = 2;
        while (Tag::where('slug', $slug)->exists()) {
            $slug = $base.'-'.($number++);
        }

        return $slug;
    }
}
