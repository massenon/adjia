<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FormationRequest;
use App\Models\Formation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * CRUD des formations (permissions cms-list / cms-create / cms-edit / cms-delete, voir routes/admin/formations.php).
 */
class FormationController extends Controller
{
    private const DOSSIER = 'uploaded_files/formations';

    public function index()
    {
        return view('admin.pages.formations.index', [
            'title' => 'Formations',
            'formations' => Formation::withCount(['sessions', 'inscriptions'])->orderBy('ordre')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        $formation = new Formation(['niveau' => 'initiation', 'lieu' => 'Atelier ADJIA, Abomey-Calavi', 'effectif_max' => 6, 'publie' => false, 'ordre' => (int) Formation::max('ordre') + 1]);

        return view('admin.pages.formations.create', ['title' => 'Nouvelle formation', 'formation' => $formation]);
    }

    public function store(FormationRequest $request)
    {
        $formation = DB::transaction(function () use ($request) {
            $formation = Formation::create($this->champs($request));
            $this->enfants($formation, $request);

            return $formation;
        });
        $this->enregistrerImage($formation, $request);

        return redirect()->route('admin.formations.edit', $formation)->with('success', 'Formation créée.');
    }

    public function edit(Formation $formation)
    {
        return view('admin.pages.formations.edit', ['title' => 'Modifier la formation', 'formation' => $formation->load('sessions', 'faqs')]);
    }

    public function update(FormationRequest $request, Formation $formation)
    {
        DB::transaction(function () use ($request, $formation) {
            $formation->update($this->champs($request));
            $this->enfants($formation, $request);
        });
        $this->enregistrerImage($formation, $request);

        return redirect()->route('admin.formations.edit', $formation)->with('success', 'Formation enregistrée.');
    }

    public function destroy(Formation $formation)
    {
        $this->supprimerFichier($formation->image);
        $formation->delete();

        return redirect()->route('admin.formations.index')->with('success', 'Formation supprimée.');
    }

    /** Publier / dépublier. */
    public function toggle(Formation $formation)
    {
        $formation->update(['publie' => !$formation->publie]);

        return redirect()->route('admin.formations.index')->with('success', $formation->publie ? 'Formation publiée.' : 'Formation retirée du site.');
    }

    /** Monte ou descend la formation dans l'ordre d'affichage. */
    public function ordre(Formation $formation, string $sens)
    {
        abort_unless(in_array($sens, ['haut', 'bas'], true), 404);
        DB::transaction(function () use ($formation, $sens) {
            $liste = Formation::orderBy('ordre')->orderBy('id')->lockForUpdate()->get()->values();
            $i = $liste->search(fn ($f) => $f->id === $formation->id);
            $j = $sens === 'haut' ? $i - 1 : $i + 1;
            if ($i === false || $j < 0 || $j >= $liste->count()) {
                return;
            }
            $liste = $liste->all();
            [$liste[$i], $liste[$j]] = [$liste[$j], $liste[$i]];
            foreach ($liste as $rang => $f) {
                Formation::whereKey($f->id)->update(['ordre' => $rang + 1]);
            }
        });

        return redirect()->route('admin.formations.index');
    }

    /** Copie la formation (brouillon, sessions non copiées, image copiée). */
    public function dupliquer(Formation $formation)
    {
        $copie = DB::transaction(function () use ($formation) {
            $copie = $formation->replicate(['slug', 'image', 'publie', 'ordre']);
            $copie->titre = Str::limit($formation->titre, 170, '') . ' (copie)';
            $copie->slug = null;
            $copie->publie = false;
            $copie->ordre = (int) Formation::max('ordre') + 1;
            $copie->save();
            foreach ($formation->faqs as $faq) {
                $copie->faqs()->create($faq->only(['question', 'reponse', 'ordre']));
            }

            return $copie;
        });
        if ($formation->image && File::exists(public_path(self::DOSSIER . '/' . $formation->image))) {
            $nom = Str::random(32) . '.' . File::extension($formation->image);
            File::copy(public_path(self::DOSSIER . '/' . $formation->image), public_path(self::DOSSIER . '/' . $nom));
            $copie->update(['image' => $nom]);
        }

        return redirect()->route('admin.formations.edit', $copie)->with('success', 'Formation dupliquée en brouillon : relisez-la avant de la publier.');
    }

    private function champs(FormationRequest $request): array
    {
        $data = $request->safe()->only([
            'titre', 'slug', 'resume', 'objectifs', 'public_vise', 'prerequis', 'niveau', 'programme', 'duree_jours', 'duree_heures',
            'duree_libelle', 'bonus', 'effectif_max', 'lieu', 'materiel_fourni', 'livrable', 'prix',
        ]);
        $data['slug'] = ($data['slug'] ?? null) ?: null;
        $data['publie'] = $request->boolean('publie');
        $data['ordre'] = (int) $request->input('ordre', 0);

        return $data;
    }

    /** Sessions et FAQ : remplacées par les lignes du formulaire (lignes vides ignorées). */
    private function enfants(Formation $formation, FormationRequest $request): void
    {
        $formation->sessions()->delete();
        foreach ((array) $request->input('sessions', []) as $s) {
            if (!empty($s['date_debut'])) {
                $formation->sessions()->create([
                    'date_debut' => $s['date_debut'],
                    'places' => $s['places'] ?: null,
                    'statut' => $s['statut'] ?: 'ouverte',
                ]);
            }
        }
        $formation->faqs()->delete();
        $rang = 0;
        foreach ((array) $request->input('faqs', []) as $q) {
            if (trim((string) ($q['question'] ?? '')) !== '' && trim((string) ($q['reponse'] ?? '')) !== '') {
                $formation->faqs()->create(['question' => trim($q['question']), 'reponse' => trim($q['reponse']), 'ordre' => ++$rang]);
            }
        }
    }

    private function enregistrerImage(Formation $formation, FormationRequest $request): void
    {
        if ($request->boolean('supprimer_image') && !$request->hasFile('image')) {
            $this->supprimerFichier($formation->image);
            $formation->update(['image' => null]);
        }
        if (!$request->hasFile('image')) {
            return;
        }
        $nom = $this->traiterImage($request->file('image'));
        if ($nom === null) {
            return;
        }
        $this->supprimerFichier($formation->image);
        $formation->update(['image' => $nom]);
    }

    /** Ré-encode l'image avec GD (neutralise tout contenu caché) et la limite à 1280 px de large. */
    private function traiterImage(UploadedFile $fichier): ?string
    {
        $info = @getimagesize($fichier->getRealPath());
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }
        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($fichier->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($fichier->getRealPath()),
            default => @imagecreatefromwebp($fichier->getRealPath()),
        };
        if (!$source) {
            return null;
        }
        [$w, $h] = [imagesx($source), imagesy($source)];
        if ($w > 1280) {
            $source = imagescale($source, 1280, (int) round($h * 1280 / $w));
        }
        $fond = imagecreatetruecolor(imagesx($source), imagesy($source));
        imagefill($fond, 0, 0, imagecolorallocate($fond, 255, 255, 255));
        imagecopy($fond, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));

        File::ensureDirectoryExists(public_path(self::DOSSIER));
        $nom = Str::random(32) . '.jpg';
        imagejpeg($fond, public_path(self::DOSSIER . '/' . $nom), 85);

        return $nom;
    }

    private function supprimerFichier(?string $nom): void
    {
        if ($nom && File::exists(public_path(self::DOSSIER . '/' . $nom))) {
            File::delete(public_path(self::DOSSIER . '/' . $nom));
        }
    }
}
