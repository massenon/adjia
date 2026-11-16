<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Realisation;

class RealisationController extends Controller
{
    public function index()
    {
        $realisations = Realisation::publiees()->get();
        $photos = $realisations->where('type', 'photo')->values();
        $videos = $realisations->where('type', 'video')->values();

        // Filtres : uniquement les catégories qui contiennent au moins une réalisation publiée.
        $categories = collect(Realisation::CATEGORIES)->filter(fn ($libelle, $cle) => $realisations->contains('categorie', $cle));

        return view('front.pages.realisations.index', compact('photos', 'videos', 'categories'));
    }
}
