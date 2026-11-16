<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\ResponsiveImage;

class MediaController extends Controller
{
    public function show(int $width, string $path)
    {
        $file = ResponsiveImage::generate($width, preg_replace('/\.webp$/', '', $path));
        abort_if($file === null, 404);

        return response()->file($file, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
