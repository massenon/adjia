<?php

namespace App\Services\Compta;

use App\Exceptions\Compta\ComptaException;
use App\Models\Compta\Exercice;
use App\Models\Compta\Periode;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Exercices (un seul ouvert à la fois, garanti aussi par la base) et périodes mensuelles verrouillables.
 * Une période verrouillée ou un exercice clôturé n'accepte plus aucune écriture.
 */
class ExerciceService
{
    public function __construct(private ComptaAudit $audit)
    {
    }

    public function ouvert(): ?Exercice
    {
        return Exercice::ouvert()->first();
    }

    /** Exercice OUVERT couvrant la date (les écritures ne s'enregistrent que dans un exercice ouvert). */
    public function pourDate(CarbonInterface $date): ?Exercice
    {
        return Exercice::ouvert()->whereDate('date_debut', '<=', $date->toDateString())->whereDate('date_fin', '>=', $date->toDateString())->first();
    }

    /**
     * Premier jour de l'exercice le plus récent dont les à-nouveaux ont été générés : avant cette date, les soldes des tiers
     * sont déjà repris par les lignes d'à-nouveau (on ne les compte pas deux fois dans les lignes ouvertes et la balance âgée).
     */
    public function ancrage(): ?string
    {
        $date = Exercice::where('a_nouveaux_generes', true)->max('date_debut');

        return $date === null ? null : substr((string) $date, 0, 10);
    }

    public function periodePour(Exercice $exercice, CarbonInterface $date): ?Periode
    {
        return Periode::where('exercice_id', $exercice->id)->whereDate('date_debut', '<=', $date->toDateString())->whereDate('date_fin', '>=', $date->toDateString())->first();
    }

    /**
     * Exercice utilisable à cette date. Sur une installation vierge (aucun exercice, quelle que soit la date), l'exercice de
     * l'année civile est créé automatiquement ; sinon rien n'est inventé : la comptabilisation automatique reste en brouillon.
     */
    public function assurerPourDate(CarbonInterface $date): ?Exercice
    {
        $exercice = $this->pourDate($date);
        if ($exercice !== null || Exercice::query()->exists()) {
            return $exercice;
        }

        return $this->ouvrir(Carbon::create($date->year, 1, 1), Carbon::create($date->year, 12, 31), null, null);
    }

    public function ouvrir(CarbonInterface $debut, CarbonInterface $fin, ?string $libelle, ?int $userId): Exercice
    {
        $debut = Carbon::parse($debut->toDateString())->startOfDay();
        $fin = Carbon::parse($fin->toDateString())->startOfDay();
        if ($fin->lte($debut)) {
            throw new ComptaException('La date de fin doit être postérieure à la date de début.');
        }
        if ($debut->copy()->addMonths(24)->lt($fin)) {
            throw new ComptaException('Un exercice ne peut pas dépasser 24 mois.');
        }

        return DB::transaction(function () use ($debut, $fin, $libelle, $userId) {
            if (($ouvert = Exercice::ouvert()->lockForUpdate()->first()) !== null) {
                throw new ComptaException('L’exercice « ' . $ouvert->libelle . ' » est encore ouvert : clôturez-le avant d’en ouvrir un nouveau.');
            }
            if (Exercice::whereDate('date_debut', '<=', $fin->toDateString())->whereDate('date_fin', '>=', $debut->toDateString())->exists()) {
                throw new ComptaException('Ces dates chevauchent un exercice existant.');
            }

            $exercice = Exercice::create([
                'libelle' => $libelle !== null && trim($libelle) !== '' ? trim($libelle) : $this->libelleDefaut($debut, $fin),
                'date_debut' => $debut, 'date_fin' => $fin, 'statut' => Exercice::OUVERT, 'cle_ouvert' => 1,
            ]);
            $this->creerPeriodes($exercice);
            $this->audit->noter('exercice_ouvert', 'exercice', $exercice->id, $exercice->libelle, $userId);

            return $exercice;
        });
    }

    private function libelleDefaut(CarbonInterface $debut, CarbonInterface $fin): string
    {
        return $debut->year === $fin->year ? 'Exercice ' . $debut->year : 'Exercice ' . $debut->year . '-' . $fin->year;
    }

    /** Périodes mensuelles couvrant exactement l'exercice. */
    private function creerPeriodes(Exercice $exercice): void
    {
        $lignes = [];
        $debut = $exercice->date_debut->copy();
        while ($debut->lte($exercice->date_fin)) {
            $fin = $debut->copy()->endOfMonth()->startOfDay();
            if ($fin->gt($exercice->date_fin)) {
                $fin = $exercice->date_fin->copy();
            }
            $lignes[] = [
                'exercice_id' => $exercice->id, 'libelle' => ucfirst($debut->locale('fr')->translatedFormat('F Y')),
                'date_debut' => $debut->toDateString(), 'date_fin' => $fin->toDateString(), 'verrouillee' => false,
                'created_at' => now(), 'updated_at' => now(),
            ];
            $debut = $fin->copy()->addDay();
        }
        Periode::insert($lignes);
    }

    public function verrouiller(Periode $periode, ?int $userId): Periode
    {
        $periode->forceFill(['verrouillee' => true, 'verrouillee_le' => now(), 'verrouillee_par' => $userId])->save();
        $this->audit->noter('periode_verrouillee', 'periode', $periode->id, $periode->libelle, $userId);

        return $periode;
    }

    public function deverrouiller(Periode $periode, ?int $userId): Periode
    {
        if ($periode->exercice->statut === Exercice::CLOTURE) {
            throw new ComptaException('L’exercice est clôturé : ses périodes ne peuvent plus être déverrouillées.');
        }
        $periode->forceFill(['verrouillee' => false, 'verrouillee_le' => null, 'verrouillee_par' => null])->save();
        $this->audit->noter('periode_deverrouillee', 'periode', $periode->id, $periode->libelle, $userId);

        return $periode;
    }
}
