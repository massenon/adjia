<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Images redimensionnées et converties en WebP à la demande.
 *
 * Le premier appel à /media/{largeur}/{chemin}.webp génère le fichier dans
 * public/media ; Apache le sert ensuite directement (cache navigateur 1 an).
 */
class ResponsiveImage
{
    public const WIDTHS = [64, 160, 320, 480, 640, 960, 1280];

    /** Dossiers publics dont les images peuvent être redimensionnées. */
    private const ROOTS = ['uploaded_files/', 'frontend/amerce/images/'];

    private const RASTER = ['jpg', 'jpeg', 'png'];

    /** URL d'une variante WebP, ou de l'original si le format n'est pas convertible. */
    public static function url(string $relative, int $width): string
    {
        $relative = ltrim($relative, '/');
        if (! in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), self::RASTER, true)
            || ! File::exists(public_path($relative))) {
            return asset($relative);
        }

        return url('media/' . $width . '/' . $relative . '.webp');
    }

    /** Valeur de l'attribut srcset pour les largeurs demandées (ne dépasse pas la largeur native). */
    public static function srcset(string $relative, array $widths): string
    {
        $native = @getimagesize(public_path(ltrim($relative, '/')))[0] ?? null;
        $widths = array_filter($widths, fn ($w) => $native === null || $w <= $native) ?: [min($widths)];

        return collect($widths)->map(fn ($w) => self::url($relative, $w) . ' ' . $w . 'w')->implode(', ');
    }

    /** Génère (si besoin) la variante et renvoie son chemin disque, ou null si la source est invalide. */
    public static function generate(int $width, string $relative): ?string
    {
        if (! in_array($width, self::WIDTHS, true) || str_contains($relative, '..')
            || ! Str::startsWith($relative, self::ROOTS)
            || ! in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), self::RASTER, true)) {
            return null;
        }
        $source = public_path($relative);
        if (! File::isFile($source)) {
            return null;
        }
        $target = public_path('media/' . $width . '/' . $relative . '.webp');
        if (! File::exists($target)) {
            File::ensureDirectoryExists(dirname($target));
            $image = self::load($source);
            if ($image === null) {
                return null;
            }
            $scaled = imagescale($image, min($width, imagesx($image)), -1, IMG_BICUBIC);
            // Vignettes (cartes, catégories) un peu plus compressées ; grandes images (bandeau, fiches) à 72.
            imagewebp($scaled, $target, $width <= 640 ? 66 : 72);
        }

        return $target;
    }

    private static function load(string $source): ?\GdImage
    {
        $image = match (strtolower(pathinfo($source, PATHINFO_EXTENSION))) {
            'png' => @imagecreatefrompng($source),
            default => @imagecreatefromjpeg($source),
        };
        if (! $image) {
            return null;
        }
        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }
}
