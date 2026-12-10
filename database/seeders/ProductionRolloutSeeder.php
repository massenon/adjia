<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Données nécessaires à la mise en production, dans l'ordre des dépendances (voir docs/DEPLOIEMENT.md).
 * À lancer par « php artisan adjia:deployer-donnees » APRÈS une sauvegarde de la base (mysqldump).
 *
 * Deux familles d'étapes :
 *  - « référence » : permissions, unités, plan comptable, base de connaissances... Chaque seeder ne crée que ce qui manque
 *    et ne modifie jamais ce que l'administration a personnalisé : relançable à chaque mise à jour.
 *  - « contenu » : réglages de marque, SEO, menus, FAQ, catalogue. Ces seeders REMETTENT les valeurs de référence
 *    (prix du catalogue, réglages de contact, textes) : ils écraseraient les retouches faites ensuite dans l'administration.
 *    Ils ne tournent donc qu'une fois (date mémorisée dans le réglage « rollout_contenu_applique »), sauf demande
 *    explicite (forcerContenu / option --forcer-contenu).
 */
class ProductionRolloutSeeder extends Seeder
{
    public const REFERENCE = 'reference';

    public const CONTENU = 'contenu';

    /** Réglage (table settings) qui mémorise la date d'application du contenu. */
    public const MEMOIRE = 'rollout_contenu_applique';

    /** @var bool */
    private $forcerContenu = false;

    /** Étapes, dans l'ordre d'exécution : classe, famille, titre et effet. */
    public static function etapes(): array
    {
        return [
            [StockDefaultsSeeder::class, self::REFERENCE, 'Unités et emplacements de stock', 'Crée les unités (feuille, m², kg...) et les emplacements Atelier et Magasin s\'ils manquent. Doit précéder la caisse.'],
            [StockPermissionsSeeder::class, self::REFERENCE, 'Permissions Stock et Achats', 'Crée les permissions stock-* et achats-* et les donne au rôle Super Admin.'],
            [ChatPermissionsSeeder::class, self::REFERENCE, 'Permissions de l\'assistant de chat', 'Crée les permissions chat-* et les donne au rôle Super Admin.'],
            [CrmPermissionsSeeder::class, self::REFERENCE, 'Permissions du CRM', 'Crée les permissions crm-* et les donne au rôle Super Admin.'],
            [FacturationPermissionsSeeder::class, self::REFERENCE, 'Permissions de la facturation', 'Crée les permissions de facturation et les donne au rôle Super Admin.'],
            [CaissePermissionsSeeder::class, self::REFERENCE, 'Caisse : permissions et points de vente', 'Crée les permissions caisse-* et les points de vente Atelier et Boutique (rattachés aux emplacements de stock).'],
            [ComptaPermissionsSeeder::class, self::REFERENCE, 'Permissions de la comptabilité', 'Crée les permissions compta-* et les donne au rôle Super Admin.'],
            [ComptaPlanComptableSeeder::class, self::REFERENCE, 'Plan comptable SYSCOHADA', 'Importe database/data/syscohada_plan_comptable.csv ; les sous-comptes personnalisés sont conservés. Doit précéder les correspondances.'],
            [ComptaDefaultsSeeder::class, self::REFERENCE, 'Journaux et correspondances comptables', 'Crée les journaux (VE, AC, BQ, CA, MM, OD, AN) et les correspondances de comptes par défaut, sans toucher à celles déjà personnalisées.'],
            [LocalPaymentPlatformsSeeder::class, self::REFERENCE, 'Moyens de paiement FedaPay, KKiaPay, WhatsApp', 'Crée les trois moyens de paiement s\'ils manquent. Les clés secrètes ne sont pas concernées (fichier .env).'],
            [ChatKbSeeder::class, self::REFERENCE, 'Base de connaissances de l\'assistant', 'Crée les articles initiaux (marqués « à valider ») ; un article déjà modifié n\'est jamais écrasé.'],
            [RealisationsNouveautesSeeder::class, self::REFERENCE, 'Nouvelles vidéos de réalisations (décembre 2026)', 'Ajoute 29 vidéos en tête de la page Réalisations (les plus récentes d\'abord) ; une réalisation existante n\'est jamais modifiée. Les fichiers sont dans public/uploaded_files/atelier/videos : à envoyer sur le serveur.'],
            [AdjiaContentSeeder::class, self::CONTENU, 'Contenu de marque, SEO, menus, FAQ, formations, réalisations', 'REMET les réglages du site (nom, téléphone, WhatsApp, e-mail, adresse, textes), la devise FCFA (supprime les autres devises), les balises SEO des pages, les noms de menus et les FAQ. Crée les formations et réalisations absentes sans toucher aux existantes.'],
            [AdjiaLogoSeeder::class, self::CONTENU, 'Nouveau logo ADJIA', "REMET les réglages du logo (principal, pied de page, favicon) sur les fichiers du nouveau logo, copiés dans public/uploaded_files : un logo téléversé ensuite depuis l'administration serait remplacé si l'étape est rejouée."],
            [FrenchContentSyncSeeder::class, self::CONTENU, 'Contenu éditorial en français', 'Recopie les colonnes en_* (vrai texte français saisi par le client) vers fr_* pour les pages À propos, accueil, sliders, bannières et histoire de l\'entreprise ; vide le texte arabe résiduel.'],
            [AdjiaCatalogRebuildSeeder::class, self::CONTENU, 'Catalogue ADJIA (catégories et produits)', 'Voir docs/DEPLOIEMENT.md, section « Effet sur le catalogue » : 12 catégories actives, 73 produits hérités reclassés, retitrés, réécrits, remis aux prix de référence et réactivés ; 21 produits ADJIA ajoutés ; 10 produits actifs réécrits ; 19 doublons désactivés (Status=0, rien n\'est supprimé).'],
            [RealisationsClientsSeeder::class, self::REFERENCE, 'Clients des réalisations (« Ils nous ont fait confiance »)', 'Doit suivre le contenu (qui crée les 19 premières réalisations). Renseigne le nom du client (entreprise, commerce ou événement lu sur l\'enseigne, la plaque ou le trophée) sur 24 réalisations vidéo ; seuls les champs vides sont remplis, jamais un nom déjà saisi. Alimente la section de l\'accueil.'],
            [CartSettingSeeder::class, self::REFERENCE, 'Panier et commande en ligne désactivés', 'Crée le réglage « cart_enabled » à 0 s\x27il manque : le panier, « Commander » et le paiement en ligne sont masqués, WhatsApp et le devis restent. Se réactive dans Administration > Réglages généraux ; une valeur déjà choisie n\x27est jamais écrasée.'],
            [RealisationsAtelierSeeder::class, self::REFERENCE, 'Photos de la page Réalisations (4 photos)', 'Retire 4 des 6 photos d\'origine (équipe, sac à main x3) de la section « Photos de l\'atelier » et ajoute 2 photos extraites de vidéos ; les fichiers restent sur le disque. Doit suivre le contenu.'],
            [EnseignesModelesSeeder::class, self::REFERENCE, 'Trois enseignes extérieures : prix de départ et photos de modèles', 'Doit suivre le catalogue. Renseigne « À partir de 200 000 / 170 000 / 150 000 FCFA » (produits toujours sur demande) et remplace la galerie des 3 enseignes extérieures (lumineuse 3D, creusée lumineuse, 3D non lumineuse) par des photos de réalisations ADJIA suivies des images déjà en place. Copie des posters déjà présents dans public/uploaded_files/atelier/videos/posters : à envoyer sur le serveur.'],
            [ProduitsRealisationsSeeder::class, self::REFERENCE, 'Réalisations liées aux produits', 'Doit suivre les réalisations et le catalogue. Relie 20 produits (enseignes, plaques, kakémono, figurines, trophées) aux vidéos de réalisations de la même famille : leur fiche affiche une section « Nos réalisations ». Un produit déjà relié n\'est jamais touché : les liens modifiés dans l\'administration sont conservés.'],
        ];
    }

    /** Seeders qui ne doivent JAMAIS tourner en production, avec la raison. */
    public static function interdits(): array
    {
        return [
            StockDemoSeeder::class => 'Articles, fournisseurs et nomenclature fictifs (refuse de tourner hors local et test).',
            CrmDemoSeeder::class => '40 clients, interactions et opportunités fictifs (refuse de tourner hors local et test).',
            RemoveDemoSocialProofSeeder::class => 'Supprime des témoignages et avis : refuse de tourner hors local et test pour ne jamais effacer de vrais avis par accident. En production, supprimer les faux témoignages depuis l\'administration après vérification.',
            DatabaseSeeder::class => 'Réinitialise le thème de démonstration (comptes admin@gmail.com et user1..4, produits et avis fictifs, mot de passe 123456).',
            UserTableSeeder::class => 'Crée des comptes de démonstration avec un mot de passe connu.',
            AdminTableSeeder::class => 'Crée le compte administrateur superadmin@gmail.com avec un mot de passe connu.',
            RolesTableSeeder::class => 'Rôles du thème d\'origine : la production a déjà ses rôles ; les permissions des modules sont posées par les étapes ci-dessus.',
            ProductTableSeeder::class => 'Produits de démonstration du thème (remplacés par le catalogue ADJIA).',
            PaymentPlatformsTableSeeder::class => 'Passerelles du thème (PayPal, Stripe...) : inutiles, seuls FedaPay, KKiaPay et WhatsApp sont utilisés.',
        ];
    }

    public function forcerContenu(bool $forcer = true): self
    {
        $this->forcerContenu = $forcer;

        return $this;
    }

    /** Date d'application du contenu, ou null s'il n'a jamais été appliqué. */
    public static function contenuAppliqueLe(): ?string
    {
        return DB::table('settings')->where('slug', self::MEMOIRE)->value('value') ?: null;
    }

    /** Étapes avec, pour chacune, « prevue » (sera exécutée) : le contenu déjà appliqué est sauté sauf si on le force. */
    public function plan(): array
    {
        $saute = ! $this->forcerContenu && self::contenuAppliqueLe() !== null;

        return array_map(function (array $etape) use ($saute) {
            return ['classe' => $etape[0], 'famille' => $etape[1], 'titre' => $etape[2], 'effet' => $etape[3], 'prevue' => ! ($saute && $etape[1] === self::CONTENU)];
        }, self::etapes());
    }

    public function run()
    {
        $contenuExecute = false;
        foreach ($this->plan() as $etape) {
            if (! $etape['prevue']) {
                $this->command?->line('  contenu déjà appliqué, ignoré : ' . $etape['titre']);
                continue;
            }
            $this->call($etape['classe']);
            $contenuExecute = $contenuExecute || $etape['famille'] === self::CONTENU;
        }

        if ($contenuExecute) {
            // Première date conservée : un contenu rejoué sur demande ne modifie donc pas cette trace.
            if (self::contenuAppliqueLe() === null) {
                DB::table('settings')->insert(['slug' => self::MEMOIRE, 'value' => now()->toDateTimeString(), 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
