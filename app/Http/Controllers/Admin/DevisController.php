<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DevisDemande;
use Illuminate\Support\Facades\Storage;

class DevisController extends Controller
{
    public function index()
    {
        return view('admin.pages.devis.index', [
            'title' => 'Demandes de devis',
            'demandes' => DevisDemande::with('client')->latest()->paginate(20),
        ]);
    }

    /** Pièce jointe : toujours servie en téléchargement (jamais interprétée par le navigateur). */
    public function fichier(DevisDemande $demande)
    {
        abort_unless($demande->fichier_chemin && Storage::disk('local')->exists($demande->fichier_chemin), 404);

        return Storage::disk('local')->download($demande->fichier_chemin, $demande->fichier_nom ?: basename($demande->fichier_chemin), [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => 'application/octet-stream',
        ]);
    }
}
