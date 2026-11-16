{{-- Vidéo de l'atelier : lecture au clic, aucune précharge ni lecture automatique. Var : $key (clé de config/atelier.php), $heading (optionnel, niveau de titre non requis). --}}
@php
    $v = config('atelier.videos.' . $key);
    // Version web (MP4 H.264 720p max, faststart) si elle existe, sinon l'original fourni par le client.
    $webSrc = $v ? 'uploaded_files/atelier/videos/web/' . pathinfo($v['src'], PATHINFO_FILENAME) . '.mp4' : null;
    if ($v && file_exists(public_path($webSrc))) { $v['src'] = $webSrc; $v['type'] = 'video/mp4'; }
@endphp
@if ($v && file_exists(public_path($v['src'])))
    <figure class="atelier-video">
        <video controls preload="none" playsinline width="{{ $v['width'] }}" height="{{ $v['height'] }}"
            poster="{{ \App\Support\ResponsiveImage::url($v['poster'], 640) }}" aria-label="{{ $v['label'] }}" title="{{ $v['label'] }}">
            <source src="{{ asset($v['src']) }}" type="{{ $v['type'] }}">
            {{ __('Votre navigateur ne lit pas cette vidéo.') }} <a href="{{ asset($v['src']) }}">{{ __('Télécharger la vidéo') }}</a>
        </video>
        <figcaption class="text-caption-01 cl-text-2"><span class="visually-hidden">{{ __("Description de la vidéo :") }} </span>{{ $v["description"] }}</figcaption>
    </figure>
@endif
