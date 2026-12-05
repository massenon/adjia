<?php

namespace Database\Seeders;

use App\Models\Formation;
use Illuminate\Database\Seeder;

/**
 * Formations professionnelles ADJIA : les 10 modules, durées et prix du tableau officiel remis par le client
 * (« Formations professionnelles ADJIA », décembre 2026), plus les bonus offerts pour tous les modules.
 *
 * Relançable : les champs du tableau (titre, contenu, durée, prix) sont remis à jour, mais la publication, l'ordre,
 * l'image, les sessions et les FAQ déjà saisis dans l'administration ne sont jamais touchés.
 * Les cinq formations indicatives d'origine (contenu et prix non validés) sont dépubliées, jamais supprimées : leurs
 * éventuelles demandes d'inscription restent consultables.
 * Aucune session datée, aucun programme jour par jour, aucun avis : seul ce que le client a fourni est publié.
 */
class FormationsSeeder extends Seeder
{
    private const LIEU = 'Atelier ADJIA, Abomey-Calavi';

    private const LIVRABLE = 'Attestation de fin de formation ADJIA (document interne, sans valeur de diplôme officiel)';

    /** Formations indicatives remplacées par les modules du tableau officiel. */
    public const ANCIENS_SLUGS = [
        'decoupe-gravure-laser-co2', 'impression-uv-grand-format', 'decoupe-fraisage-cnc',
        'conception-fabrication-enseignes', 'personnalisation-objets-trophees',
    ];

    /** Bonus offerts avec tous les modules. */
    public const BONUS = [
        'Formation marketing digital',
        'Comment trouver des clients',
        'Comment fixer ses prix',
        'Vendre sur TikTok, Facebook et WhatsApp Business',
        'Créer son propre business rentable',
    ];

    /** Second numéro d'appel de l'atelier, indiqué sur le tableau officiel des formations. */
    public const SECOND_NUMERO = '+229 01 92 68 68 68';

    public function run(): void
    {
        // Créé s'il manque, jamais écrasé : l'administration peut le modifier ou le vider.
        \App\Models\Setting::firstOrCreate(['slug' => 'call_us_2'], ['value' => self::SECOND_NUMERO]);

        Formation::whereIn('slug', self::ANCIENS_SLUGS)->where('publie', true)->update(['publie' => false]);

        foreach ($this->catalogue() as $i => $f) {
            $faqs = $this->faqs($f['titre']);
            $formation = Formation::firstOrNew(['slug' => $f['slug']]);
            $neuve = ! $formation->exists;
            $formation->fill($f + ['niveau' => 'tous', 'lieu' => self::LIEU, 'livrable' => self::LIVRABLE, 'bonus' => implode("\n", self::BONUS)]);
            if ($neuve) {
                $formation->fill(['publie' => true, 'ordre' => $i + 1]);
            }
            $formation->save();

            if (! $formation->faqs()->exists()) {
                foreach ($faqs as $n => [$q, $a]) {
                    $formation->faqs()->create(['question' => $q, 'reponse' => $a, 'ordre' => $n + 1]);
                }
            }
        }
    }

    private function faqs(string $titre): array
    {
        return [
            ['Quelles sont les dates des prochaines sessions ?', "Les sessions sont programmées selon les inscriptions. Inscrivez-vous ou écrivez-nous sur WhatsApp : nous vous proposons une date pour « $titre »."],
            ['Quels bonus sont offerts ?', 'Tous les modules incluent : ' . implode(', ', array_map('lcfirst', self::BONUS)) . '.'],
            ['Recevrai-je un diplôme ?', "Vous recevez une attestation de fin de formation ADJIA. Il ne s'agit pas d'un diplôme ou d'une certification officielle."],
        ];
    }

    /** Ordre du tableau officiel : titre, contenu principal (résumé), durée, prix en FCFA. */
    private function catalogue(): array
    {
        return [
            [
                'titre' => 'Enseigne extérieure', 'slug' => 'formation-enseigne-exterieure',
                'resume' => 'Lettres boîtiers, LED, aluminium, fabrication et pose sur chantier.',
                'objectifs' => "Fabriquer des lettres boîtiers\nTravailler la LED et l'aluminium\nFabriquer une enseigne extérieure complète\nPoser l'enseigne sur chantier",
                'duree_libelle' => '3 mois', 'prix' => 200000,
            ],
            [
                'titre' => 'Enseigne intérieure', 'slug' => 'formation-enseigne-interieure',
                'resume' => 'Plaques, signalétique, stickers et décoration murale professionnelle.',
                'objectifs' => "Réaliser des plaques et de la signalétique\nRéaliser des stickers\nConcevoir une décoration murale professionnelle",
                'duree_libelle' => '1 mois', 'prix' => 150000,
            ],
            [
                'titre' => 'Trophées personnalisés et photos de table', 'slug' => 'formation-trophees-photos-de-table',
                'resume' => 'Découpe, gravure et finitions premium pour trophées et photos de table personnalisés.',
                'objectifs' => "Découper et graver un trophée\nRéaliser une photo de table personnalisée\nSoigner les finitions premium",
                'duree_libelle' => '3 semaines', 'prix' => 120000,
            ],
            [
                'titre' => 'Tableaux personnalisés', 'slug' => 'formation-tableaux-personnalises',
                'resume' => 'Impression, cadres et décoration murale artistique.',
                'objectifs' => "Imprimer un visuel pour un tableau\nRéaliser et monter des cadres\nCréer une décoration murale artistique",
                'duree_libelle' => '3 semaines', 'prix' => 120000,
            ],
            [
                'titre' => 'Horloges murales personnalisées', 'slug' => 'formation-horloges-murales-personnalisees',
                'resume' => 'Fabrication complète d’une horloge murale personnalisée, mécanisme compris.',
                'objectifs' => "Fabriquer une horloge murale de A à Z\nMonter le mécanisme",
                'duree_libelle' => '2 semaines', 'prix' => 100000,
            ],
            [
                'titre' => 'Machine CNC', 'slug' => 'formation-machine-cnc',
                'resume' => 'Découpe du bois, du MDF et de l’acrylique à la machine CNC.',
                'objectifs' => "Utiliser la machine CNC\nDécouper le bois, le MDF et l'acrylique",
                'duree_libelle' => '1 mois', 'prix' => 200000,
            ],
            [
                'titre' => 'Machine laser CO2', 'slug' => 'formation-machine-laser-co2',
                'resume' => 'Gravure et découpe du plexiglas et du bois au laser CO2.',
                'objectifs' => "Utiliser la machine laser CO2\nGraver et découper le plexiglas et le bois",
                'duree_libelle' => '3 semaines', 'prix' => 180000,
            ],
            [
                'titre' => 'Imprimante UV', 'slug' => 'formation-imprimante-uv',
                'resume' => 'Impression directe sur supports et maintenance de l’imprimante UV.',
                'objectifs' => "Réaliser une impression directe\nAssurer la maintenance de l'imprimante UV",
                'duree_libelle' => '1 mois', 'prix' => 220000,
            ],
            [
                'titre' => 'Formation complète ADJIA (tous les modules)', 'slug' => 'formation-complete-adjia',
                'resume' => 'Programme global : tous les modules, pratique à l’atelier et projets réels.',
                'objectifs' => "Suivre l'ensemble des modules ADJIA\nPratiquer à l'atelier\nRéaliser des projets réels",
                'duree_libelle' => '9 mois', 'prix' => 450000,
            ],
            [
                'titre' => 'Stage pratique intensif', 'slug' => 'stage-pratique-intensif',
                'resume' => 'Immersion dans l’atelier professionnel.',
                'objectifs' => "S'immerger dans le quotidien d'un atelier professionnel",
                'duree_libelle' => '2 semaines', 'prix' => 90000,
            ],
        ];
    }
}
