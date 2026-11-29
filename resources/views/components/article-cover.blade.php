@props(['article'])

@php
    $cover = $article->coverMedia;
    $coverUrl = $cover?->url ?: $article->image_url;
@endphp

@if($cover?->is_youtube)
    <img class="media-fill" src="{{ $cover->thumbnail_url }}" alt="{{ $article->title }}" loading="lazy">
    <span class="media-play" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5L8 5.5Z"/></svg>
    </span>
@elseif($cover?->is_video)
    <video class="media-fill" src="{{ $coverUrl }}" preload="metadata" muted playsinline aria-label="{{ $article->title }}"></video>
    <span class="media-play" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5L8 5.5Z"/></svg>
    </span>
@elseif($coverUrl)
    <img class="media-fill" src="{{ $coverUrl }}" alt="{{ $article->title }}" loading="lazy">
@endif
