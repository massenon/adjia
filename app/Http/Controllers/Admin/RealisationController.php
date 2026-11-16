<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RealisationRequest;
use App\Models\Realisation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CRUD des réalisations (permissions cms-list / cms-create / cms-edit / cms-delete, voir routes/admin/realisations.php).
 * Les fichiers téléversés vont dans public/uploaded_files/realisations avec un nom aléatoire ; les médias d'atelier
 * importés par le seeder ne sont jamais supprimés du disque.
 */
class RealisationController extends Controller
{
    public function index()
    {
        return view('admin.pages.realisations.index', [
            'title' => 'Réalisations',
            'realisations' => Realisation::orderBy('ordre')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        $realisation = new Realisation(['type' => 'photo', 'categorie' => 'enseignes', 'publie' => true, 'ordre' => (int) Realisation::max('ordre') + 1]);

        return view('admin.pages.realisations.create', ['title' => 'Nouvelle réalisation', 'realisation' => $realisation]);
    }

    public function store(RealisationRequest $request)
    {
        $realisation = new Realisation($this->champs($request));
        $this->medias($realisation, $request);
        $realisation->save();
        $this->oublierCache();

        return redirect()->route('admin.realisations.edit', $realisation)->with('success', 'Réalisation créée.');
    }

    public function edit(Realisation $realisation)
    {
        return view('admin.pages.realisations.edit', ['title' => 'Modifier la réalisation', 'realisation' => $realisation]);
    }

    public function update(RealisationRequest $request, Realisation $realisation)
    {
        $realisation->fill($this->champs($request));
        $this->medias($realisation, $request);
        $realisation->save();
        $this->oublierCache();

        return redirect()->route('admin.realisations.edit', $realisation)->with('success', 'Réalisation enregistrée.');
    }

    public function destroy(Realisation $realisation)
    {
        $this->supprimerFichier($realisation->fichier);
        $this->supprimerFichier($realisation->affiche);
        $realisation->delete();
        $this->oublierCache();

        return redirect()->route('admin.realisations.index')->with('success', 'Réalisation supprimée.');
    }

    public function toggle(Realisation $realisation)
    {
        $realisation->update(['publie' => ! $realisation->publie]);
        $this->oublierCache();

        return redirect()->route('admin.realisations.index')->with('success', $realisation->publie ? 'Réalisation publiée.' : 'Réalisation retirée du site.');
    }

    public function ordre(Realisation $realisation, string $sens)
    {
        abort_unless(in_array($sens, ['haut', 'bas'], true), 404);
        DB::transaction(function () use ($realisation, $sens) {
            $liste = Realisation::orderBy('ordre')->orderBy('id')->lockForUpdate()->get()->values();
            $i = $liste->search(fn ($r) => $r->id === $realisation->id);
            $j = $sens === 'haut' ? $i - 1 : $i + 1;
            if ($i === false || $j < 0 || $j >= $liste->count()) {
                return;
            }
            $liste = $liste->all();
            [$liste[$i], $liste[$j]] = [$liste[$j], $liste[$i]];
            foreach ($liste as $rang => $r) {
                Realisation::whereKey($r->id)->update(['ordre' => $rang + 1]);
            }
        });
        $this->oublierCache();

        return redirect()->route('admin.realisations.index');
    }

    private function champs(RealisationRequest $request): array
    {
        $data = $request->safe()->only(['type', 'titre', 'slug', 'description', 'categorie', 'client_nom', 'client_fonction', 'citation']);
        $data['slug'] = ($data['slug'] ?? null) ?: null;
        foreach (['description', 'client_nom', 'client_fonction', 'citation'] as $cle) {
            $data[$cle] = filled($data[$cle] ?? null) ? trim($data[$cle]) : null;
        }
        $data['publie'] = $request->boolean('publie');
        $data['ordre'] = (int) $request->input('ordre', 0);

        return $data;
    }

    /** Fichier principal, adresse externe et affiche : remplace les anciens fichiers téléversés. */
    private function medias(Realisation $realisation, RealisationRequest $request): void
    {
        if ($request->hasFile('fichier')) {
            $fichier = $request->file('fichier');
            $ancien = $realisation->getOriginal('fichier') ?? $realisation->fichier;
            if ($realisation->type === 'photo') {
                $traite = $this->traiterImage($fichier, 1600);
                if ($traite === null) {
                    throw ValidationException::withMessages(['fichier' => 'Cette image est illisible : essayez un autre fichier.']);
                }
                $realisation->fichier = $traite['chemin'];
                $realisation->largeur = $traite['largeur'];
                $realisation->hauteur = $traite['hauteur'];
            } else {
                $nom = Str::random(32) . '.' . ($fichier->getMimeType() === 'video/webm' ? 'webm' : 'mp4');
                File::ensureDirectoryExists(public_path(Realisation::DOSSIER));
                $fichier->move(public_path(Realisation::DOSSIER), $nom);
                $realisation->fichier = Realisation::DOSSIER . '/' . $nom;
            }
            if ($ancien && $ancien !== $realisation->fichier) {
                $this->supprimerFichier($ancien);
            }
        } elseif ($realisation->type === 'video' && $request->filled('fichier_url')) {
            $ancien = $realisation->getOriginal('fichier');
            $realisation->fichier = $request->input('fichier_url');
            if ($ancien && $ancien !== $realisation->fichier) {
                $this->supprimerFichier($ancien);
            }
        }

        if ($realisation->type === 'photo' && $realisation->affiche) {
            $this->supprimerFichier($realisation->affiche);
            $realisation->affiche = null;
        }
        if ($request->boolean('supprimer_affiche') && ! $request->hasFile('affiche')) {
            $this->supprimerFichier($realisation->affiche);
            $realisation->affiche = null;
        }
        if ($request->hasFile('affiche') && $realisation->type === 'video') {
            $traite = $this->traiterImage($request->file('affiche'), 960);
            if ($traite !== null) {
                $this->supprimerFichier($realisation->affiche);
                $realisation->affiche = $traite['chemin'];
                $realisation->largeur ??= $traite['largeur'];
                $realisation->hauteur ??= $traite['hauteur'];
            }
        }
    }

    /** Ré-encode l'image avec GD (neutralise tout contenu caché) et la limite en largeur. */
    private function traiterImage(UploadedFile $fichier, int $largeurMax): ?array
    {
        $info = @getimagesize($fichier->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }
        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($fichier->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($fichier->getRealPath()),
            default => @imagecreatefromwebp($fichier->getRealPath()),
        };
        if (! $source) {
            return null;
        }
        [$w, $h] = [imagesx($source), imagesy($source)];
        if ($w > $largeurMax) {
            $source = imagescale($source, $largeurMax, (int) round($h * $largeurMax / $w));
        }
        $fond = imagecreatetruecolor(imagesx($source), imagesy($source));
        imagefill($fond, 0, 0, imagecolorallocate($fond, 255, 255, 255));
        imagecopy($fond, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));

        File::ensureDirectoryExists(public_path(Realisation::DOSSIER));
        $nom = Str::random(32) . '.jpg';
        imagejpeg($fond, public_path(Realisation::DOSSIER . '/' . $nom), 85);

        return ['chemin' => Realisation::DOSSIER . '/' . $nom, 'largeur' => imagesx($fond), 'hauteur' => imagesy($fond)];
    }

    /** Ne supprime que les fichiers téléversés par l'admin (jamais les médias d'atelier ni les URL externes). */
    private function supprimerFichier(?string $chemin): void
    {
        if ($chemin && str_starts_with($chemin, Realisation::DOSSIER . '/') && File::exists(public_path($chemin))) {
            File::delete(public_path($chemin));
        }
    }

    private function oublierCache(): void
    {
        Cache::forget('seo.sitemap');
    }
}
