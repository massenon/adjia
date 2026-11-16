<?php

namespace App\Support\Catalog;

use Illuminate\Support\Str;

/**
 * Classement d'un produit dans l'une des 12 catégories ADJIA à partir de son titre.
 * Les règles sont évaluées dans l'ordre : la première qui correspond l'emporte (voir docs/CATALOGUE.md).
 */
class ProductClassifier
{
    public const DEFAULT_CATEGORY = 1; // décoration 3D / portrait

    /** @return array<int, array{0:int,1:string,2:string}> [catégorie, expression, intitulé de la règle] */
    public static function rules(): array
    {
        return [
            [5, '/horloge/', 'Horloge'],
            [7, '/porte[ -]?(cle|clef)/', 'Porte-clés'],
            [6, '/coque|pochette/', 'Coque / pochette'],
            [16, '/trophee|cristal|recompense/', 'Trophée'],
            [8, '/enseigne|signaletique|\bqr\b|roll[ -]?up|plaque professionnelle|numeros? de chambre/', 'Enseigne / signalétique'],
            [15, '/cadre calendrier|date importante|anniversaire de mariage|plaque/', 'Cadre calendrier / date importante / plaque d’anniversaire'],
            [9, '/calendrier|photos? de table/', 'Calendrier ou photo de table'],
            [14, '/lampe|veilleuse|\bled\b|lumiere/', 'Lumière LED'],
            [12, '/cadre couple/', 'Cadre couple'],
            [13, '/tableau|arbre de vie|arbre genealogique|panneau/', 'Tableau / arbre de vie'],
            [11, '/mural|murale|infini|\bmot\b|\blove\b|cadre famil/', 'Décoration murale / mots en bois / infini'],
        ];
    }

    public static function normalize(string $title): string
    {
        return (string) Str::of($title)->ascii()->lower()->replace(['’', '\''], ' ');
    }

    public static function classify(string $title): int
    {
        $t = self::normalize($title);
        foreach (self::rules() as [$category, $pattern]) {
            if (preg_match($pattern, $t)) {
                return $category;
            }
        }

        return self::DEFAULT_CATEGORY;
    }
}
