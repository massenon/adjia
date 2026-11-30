<?php

namespace Tests\Unit;

use App\Support\ResponsiveImage;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Une largeur absente de ResponsiveImage::WIDTHS donne une image en 404 (/media/{largeur}/…).
 */
class ResponsiveImageWidthsTest extends TestCase
{
    public function test_les_largeurs_demandees_dans_les_vues_sont_autorisees(): void
    {
        $dir = dirname(__DIR__, 2) . '/resources/views';
        $erreurs = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)) as $fichier) {
            if (! str_ends_with($fichier->getFilename(), '.blade.php')) {
                continue;
            }
            preg_match_all('/:widths="\[([0-9,\s]+)\]"/', file_get_contents($fichier->getPathname()), $m);
            foreach ($m[1] as $liste) {
                foreach (array_map('intval', explode(',', $liste)) as $largeur) {
                    if (! in_array($largeur, ResponsiveImage::WIDTHS, true)) {
                        $erreurs[] = substr($fichier->getPathname(), strlen($dir) + 1) . " : largeur $largeur non autorisée";
                    }
                }
            }
        }

        $this->assertSame([], $erreurs, 'Largeurs autorisées : ' . implode(', ', ResponsiveImage::WIDTHS));
    }
}
