@props(['path', 'alt', 'width', 'height', 'sizes' => '100vw', 'widths' => [320, 640, 960], 'lazy' => true, 'priority' => false])
@php
    $path = ltrim((string) $path, '/');
    $mid = $widths[(int) floor((count($widths) - 1) / 2)];
@endphp
{{-- Image WebP redimensionnée à la demande (voir App\Support\ResponsiveImage) ; alt et title toujours renseignés. --}}
<img {{ $attributes }} src="{{ \App\Support\ResponsiveImage::url($path, $mid) }}"
    srcset="{{ \App\Support\ResponsiveImage::srcset($path, $widths) }}" sizes="{{ $sizes }}"
    width="{{ $width }}" height="{{ $height }}" alt="{{ $alt }}" title="{{ $alt }}" decoding="async"
    @if ($priority) fetchpriority="high" @elseif ($lazy) loading="lazy" @endif>
