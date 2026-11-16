<?php

namespace Database\Seeders;

use App\Models\Formation;
use Illuminate\Database\Seeder;

/**
 * Propositions de formations ADJIA (contenu, durées et prix INDICATIFS, à ajuster dans l'administration).
 * Idempotent : une formation existante (même slug) n'est jamais modifiée ni republiée, pour ne pas écraser
 * les modifications faites dans l'admin. Aucune session datée, aucun avis, aucune statistique : rien d'inventé.
 */
class FormationsSeeder extends Seeder
{
    private const LIEU = 'Atelier ADJIA, Abomey-Calavi';

    private const LIVRABLE = "Attestation de fin de formation ADJIA (document interne, sans valeur de diplôme officiel)";

    public function run(): void
    {
        foreach ($this->catalogue() as $i => $f) {
            $faqs = $f['faqs'];
            unset($f['faqs']);
            $formation = Formation::firstOrNew(['slug' => $f['slug']]);
            if ($formation->exists) {
                continue;
            }
            $formation->fill($f + ['lieu' => self::LIEU, 'livrable' => self::LIVRABLE, 'effectif_max' => 6, 'publie' => true, 'ordre' => $i + 1])->save();
            foreach ($faqs as $n => [$q, $a]) {
                $formation->faqs()->create(['question' => $q, 'reponse' => $a, 'ordre' => $n + 1]);
            }
        }
    }

    private function catalogue(): array
    {
        $faq = fn (string $sujet) => [
            ["Quelles sont les dates des prochaines sessions ?", "Les sessions sont programmées selon les inscriptions. Inscrivez-vous ou écrivez-nous sur WhatsApp : nous vous proposons une date pour « $sujet »."],
            ["Le prix comprend-il le matériel ?", "Oui, le matériel et les matières d'œuvre utilisés pendant la formation sont fournis. Les pièces réalisées peuvent être emportées."],
            ["Recevrai-je un diplôme ?", "Vous recevez une attestation de fin de formation ADJIA. Il ne s'agit pas d'un diplôme ou d'une certification officielle."],
        ];

        return [
            [
                'titre' => 'Découpe et gravure laser CO2',
                'slug' => 'decoupe-gravure-laser-co2',
                'niveau' => 'initiation',
                'resume' => "Apprenez à préparer un fichier, régler la machine et réaliser vos premières pièces découpées et gravées au laser CO2.",
                'objectifs' => "Préparer un fichier vectoriel pour la découpe et la gravure\nChoisir le matériau et régler puissance et vitesse\nRéaliser une pièce découpée et une pièce gravée\nTravailler en sécurité autour du laser",
                'public_vise' => "Entrepreneurs, créateurs, étudiants, personnes en reconversion et équipes souhaitant produire des objets personnalisés.",
                'prerequis' => "Aucun. Savoir utiliser un ordinateur est un plus.",
                'duree_jours' => 3, 'duree_heures' => 18, 'prix' => 85000,
                'programme' => "Jour 1 : sécurité, fonctionnement du laser CO2 et préparation des fichiers vectoriels\nJour 2 : matériaux (bois, MDF, acrylique, cuir), réglages et découpe de pièces\nJour 3 : gravure de logos et de textes, finitions et projet personnel",
                'materiel_fourni' => "Poste de travail et machine laser\nMatériaux d'exercice (bois, MDF, acrylique)\nÉquipements de protection\nSupport de cours",
                'faqs' => $faq('Découpe et gravure laser CO2'),
            ],
            [
                'titre' => 'Impression UV et grand format',
                'slug' => 'impression-uv-grand-format',
                'niveau' => 'initiation',
                'resume' => "Découvrez l'impression UV directe et l'impression grand format : préparation des visuels, choix des supports et réglages.",
                'objectifs' => "Préparer un visuel pour l'impression (résolution, couleurs, fond perdu)\nChoisir le support adapté à l'usage\nRéaliser une impression UV et une impression grand format\nContrôler la qualité avant livraison",
                'public_vise' => "Graphistes, entrepreneurs, revendeurs et toute personne qui veut proposer des supports imprimés personnalisés.",
                'prerequis' => "Aucun. Une première pratique d'un logiciel de dessin est un plus.",
                'duree_jours' => 2, 'duree_heures' => 12, 'prix' => 70000,
                'programme' => "Jour 1 : principes de l'impression UV et grand format, préparation des fichiers, gestion des couleurs\nJour 2 : supports (panneaux, bâches, vinyle, objets), réglages, impression d'un projet et contrôle qualité",
                'materiel_fourni' => "Poste de travail\nSupports d'exercice\nSupport de cours",
                'faqs' => $faq('Impression UV et grand format'),
            ],
            [
                'titre' => 'Découpe et fraisage CNC',
                'slug' => 'decoupe-fraisage-cnc',
                'niveau' => 'perfectionnement',
                'resume' => "Maîtrisez la fraiseuse CNC : tracés, outils, fixation des pièces, reliefs et finitions pour des pièces précises et répétables.",
                'objectifs' => "Préparer un tracé et générer le parcours d'outil\nChoisir l'outil et les paramètres de coupe selon le matériau\nFixer correctement la pièce et régler la machine\nRéaliser découpes, gravures profondes et reliefs",
                'public_vise' => "Professionnels de la fabrication, menuisiers, créateurs d'enseignes et ateliers souhaitant s'équiper ou monter en compétence.",
                'prerequis' => "Notions de dessin vectoriel ou expérience d'une machine de découpe (laser ou autre).",
                'duree_jours' => 5, 'duree_heures' => 30, 'prix' => 180000,
                'programme' => "Jour 1 : sécurité, anatomie de la machine, préparation des tracés\nJour 2 : outils, vitesses d'avance et fixation des pièces\nJour 3 : découpe de panneaux et de plaques épaisses\nJour 4 : reliefs, gravures profondes et finitions\nJour 5 : projet de fin de formation et bilan",
                'materiel_fourni' => "Poste de travail et machine CNC\nOutils de coupe d'exercice\nMatériaux d'exercice\nÉquipements de protection\nSupport de cours",
                'faqs' => $faq('Découpe et fraisage CNC'),
            ],
            [
                'titre' => "Conception et fabrication d'enseignes",
                'slug' => 'conception-fabrication-enseignes',
                'niveau' => 'perfectionnement',
                'resume' => "Concevez une enseigne de A à Z : dessin, choix des matériaux, découpe, assemblage, éclairage et préparation à la pose.",
                'objectifs' => "Concevoir une enseigne adaptée à la marque et au lieu\nChoisir les matériaux (acrylique, PVC, métal) et l'éclairage\nDécouper, assembler et finir une enseigne\nPréparer la livraison et la pose",
                'public_vise' => "Entrepreneurs de la signalétique, ateliers, publicitaires et porteurs de projet dans l'enseigne.",
                'prerequis' => "Avoir suivi une initiation à la découpe (laser ou CNC) ou justifier d'une pratique équivalente.",
                'duree_jours' => 5, 'duree_heures' => 35, 'prix' => 250000,
                'programme' => "Jour 1 : analyse du besoin, dessin et choix des matériaux\nJour 2 : préparation des fichiers et découpe des éléments\nJour 3 : assemblage, collage et finitions\nJour 4 : éclairage LED, câblage et sécurité électrique\nJour 5 : contrôle, emballage, pose et bilan",
                'materiel_fourni' => "Poste de travail\nMatériaux et éclairage LED d'exercice\nOutillage d'assemblage\nSupport de cours",
                'faqs' => $faq("Conception et fabrication d'enseignes"),
            ],
            [
                'titre' => "Personnalisation d'objets et trophées",
                'slug' => 'personnalisation-objets-trophees',
                'niveau' => 'initiation',
                'resume' => "Personnalisez trophées, plaques, porte-clés et objets cadeaux par la gravure et l'impression pour lancer votre activité.",
                'objectifs' => "Concevoir un modèle de trophée ou d'objet personnalisé\nGraver et imprimer un nom, un logo ou une photo\nAssembler et présenter un produit fini\nChiffrer un produit personnalisé pour la vente",
                'public_vise' => "Porteurs de projet, boutiques, associations et particuliers qui veulent créer des objets personnalisés.",
                'prerequis' => "Aucun.",
                'duree_jours' => 2, 'duree_heures' => 12, 'prix' => 60000,
                'programme' => "Jour 1 : choix des matières (acrylique, verre, bois), modèles et préparation des fichiers\nJour 2 : gravure, impression, assemblage, finitions et calcul du prix de vente",
                'materiel_fourni' => "Poste de travail\nObjets et matières d'exercice\nSupport de cours",
                'faqs' => $faq("Personnalisation d'objets et trophées"),
            ],
        ];
    }
}
