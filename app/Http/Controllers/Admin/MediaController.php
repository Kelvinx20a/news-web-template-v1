<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => 'required|file|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        $file = $data['file'];
        $path = $file->store('media', 'public');
        $media = Media::create([
            'user_id' => $request->user()->id,
            'type' => 'image',
            'disk' => 'public',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'alt' => $file->getClientOriginalName(),
        ]);

        return response()->json([
            'id' => $media->id,
            'url' => $media->url,
            'name' => $media->original_name,
        ], 201);
    }
}
