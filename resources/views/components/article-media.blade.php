@props(['media', 'title' => ''])

@if($media->is_youtube)
    <iframe
        src="{{ $media->embed_url }}"
        title="{{ $media->caption ?: $title }}"
        loading="lazy"
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
        allowfullscreen
    ></iframe>
@elseif($media->is_video)
    <video controls preload="metadata" src="{{ $media->url }}" aria-label="{{ $media->caption ?: $title }}"></video>
@else
    <img class="media-fill" src="{{ $media->url }}" alt="{{ $media->caption ?: $title }}" loading="lazy">
@endif
