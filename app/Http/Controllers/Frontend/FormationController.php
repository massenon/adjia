<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Formation;

class FormationController extends Controller
{
    public function index()
    {
        return view('front.pages.formations.index', [
            'formations' => Formation::publiees()->with('sessions')->get(),
        ]);
    }

    public function show(string $slug)
    {
        $formation = Formation::publiees()->where('slug', $slug)->with(['sessions', 'faqs'])->firstOrFail();

        return view('front.pages.formations.show', [
            'formation' => $formation,
            'autres' => Formation::publiees()->where('id', '!=', $formation->id)->take(3)->get(),
        ]);
    }
}
