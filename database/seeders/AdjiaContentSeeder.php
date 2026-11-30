<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Contenu de marque ADJIA (idempotent) : réglages, devise FCFA, SEO 100 % français, menus, FAQ.
 * Aucune clé API ni secret ici : les clés des passerelles se saisissent dans l'admin / le .env.
 */
class AdjiaContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $this->currencies();
        $this->seo();
        $this->menus();
        $this->faqs();
        $this->call(FormationsSeeder::class);
        $this->call(RealisationsSeeder::class);
    }

    private function settings(): void
    {
        $values = [
            'app_title' => 'ADJIA Company',
            'title' => 'ADJIA Company — Impression, découpe laser et décoration 3D personnalisée',
            'footer_title' => '© ' . date('Y') . ' ADJIA Company. Tous droits réservés.',
            'meta_author' => 'ADJIA Company',
            'meta_description' => "ADJIA Company transforme vos idées en objets uniques : impression grand format, 3D et UV, découpe laser CO2, CNC, gravure et décoration personnalisée au Bénin.",
            'meta_keywords' => 'impression grand format, impression UV, impression 3D, découpe laser CO2, découpe CNC, gravure, marquage, décoration personnalisée, enseigne, trophée, horloge murale personnalisée, porte-clés personnalisé, Bénin, Cotonou',
            // Téléphone d'appel et numéro WhatsApp (confirmés par le client)
            'call_us' => '+229 01 63 77 87 79',
            'whatsapp' => '+229 63 77 87 79',
            'email' => 'contact@adjiacompany.com',
            'address' => 'Atelier ADJIA',
            'state' => 'Abomey-Calavi',
            'country' => 'Bénin',
            'news_letter' => "Recevez en avant-première nos nouvelles créations,<br>nos offres et nos conseils de personnalisation.",
            'news_letter_title' => 'Paiement sécurisé : FedaPay, KKiaPay, Mobile Money et WhatsApp',
            'estimating_delivery' => '2 à 7 jours ouvrés',
            'default_currency' => 'XOF',
            'default_language' => 'fr',
            'shipping_free_text' => 'Devis gratuit sous 24 h',
        ];
        foreach ($values as $slug => $value) {
            DB::table('settings')->updateOrInsert(['slug' => $slug], ['value' => $value, 'updated_at' => now()]);
        }
    }

    private function currencies(): void
    {
        // Les prix du catalogue sont saisis en FCFA : XOF = 1. Les autres devises sont indicatives.
        $rows = [
            ['currency' => 'XOF', 'iso' => 'xof', 'symbol' => 'FCFA', 'position' => 'after', 'convert_from_usd' => 1],
            ['currency' => 'EUR', 'iso' => 'eur', 'symbol' => '€', 'position' => 'after', 'convert_from_usd' => 0.0015245],
            ['currency' => 'USD', 'iso' => 'usd', 'symbol' => '$', 'position' => 'before', 'convert_from_usd' => 0.0016],
        ];
        foreach ($rows as $row) {
            DB::table('currencies')->updateOrInsert(['currency' => $row['currency']], $row + ['updated_at' => now(), 'created_at' => now()]);
        }
        DB::table('currencies')->whereNotIn('currency', array_column($rows, 'currency'))->delete();
    }

    private function seo(): void
    {
        $kw = 'ADJIA Company, personnalisation, impression, découpe laser, gravure, Bénin';
        $rows = [
            'home' => ['Décoration 3D, impression et découpe laser personnalisées au Bénin', "Horloges, tableaux, enseignes, trophées, porte-clés : ADJIA donne vie à vos idées par l'impression grand format, 3D et UV, la découpe laser CO2, la CNC et la gravure. Devis gratuit sous 24 h.", $kw . ', décoration 3D personnalisée'],
            'about-us' => ["À propos d'ADJIA : l'atelier de personnalisation qui sublime vos idées", "Découvrez l'histoire, le savoir-faire et les engagements d'ADJIA Company : un atelier béninois dédié aux créations sur mesure, de l'idée à la livraison.", $kw . ', atelier, savoir-faire'],
            'blog' => ['Blog ADJIA : conseils, inspirations et tendances de la personnalisation', "Guides pratiques, idées cadeaux et coulisses de fabrication : tout pour réussir vos projets d'impression, de découpe laser et de gravure.", $kw . ', conseils, idées cadeaux'],
            'contact' => ['Contact et devis gratuit : parlons de votre projet ADJIA', "Appelez le +229 01 63 77 87 79 ou écrivez-nous sur WhatsApp au +229 63 77 87 79. Réponse et devis personnalisé sous 24 h.", $kw . ', devis gratuit, WhatsApp'],
            'all-products' => ['Boutique : toutes nos créations personnalisables', "Horloges murales, tableaux, enseignes, trophées, cadres, lumières LED, porte-clés : choisissez, personnalisez, commandez en ligne ou sur WhatsApp.", $kw . ', boutique, commande en ligne'],
            'cart' => ['Mon panier', "Vérifiez vos articles personnalisés avant de valider votre commande ADJIA.", $kw],
            'checkout' => ['Valider ma commande en toute sécurité', "Finalisez votre commande ADJIA : paiement par FedaPay, KKiaPay, Mobile Money ou commande via WhatsApp.", $kw . ', paiement sécurisé'],
            'wishlist' => ['Mes favoris', "Retrouvez les créations ADJIA que vous avez mises de côté.", $kw],
            'compare' => ['Comparer les produits', "Comparez les matériaux, dimensions et prix de vos créations ADJIA préférées.", $kw],
            'sign-in' => ['Connexion à mon compte', "Connectez-vous pour suivre vos commandes, vos devis et vos favoris ADJIA.", $kw],
            'sign-up' => ['Créer mon compte client', "Créez votre compte ADJIA pour commander plus vite et suivre chaque étape de fabrication.", $kw],
            'forget-password' => ['Mot de passe oublié', "Recevez un lien sécurisé pour réinitialiser votre mot de passe ADJIA.", $kw],
            'reset-password' => ['Nouveau mot de passe', "Choisissez un nouveau mot de passe pour votre compte ADJIA.", $kw],
            'terms-conditions' => ['Conditions générales de vente', "Conditions de commande, de fabrication sur mesure, de paiement et de livraison applicables chez ADJIA Company.", $kw],
            'privacy-policy' => ['Politique de confidentialité', "Comment ADJIA Company collecte, utilise et protège vos données personnelles.", $kw],
            'shipping-return' => ['Livraison et retours', "Délais, zones de livraison et conditions de retour pour vos commandes personnalisées.", $kw . ', livraison'],
            'faq' => ['Questions fréquentes : devis, fichiers, délais et livraison', "Toutes les réponses sur la personnalisation, les formats de fichiers, les délais de fabrication, les paiements et la livraison.", $kw . ', FAQ'],
            'refund-policy' => ['Politique de remboursement', "Dans quels cas et comment obtenir un remboursement ou un échange chez ADJIA.", $kw],
            'formations' => ['Formations : apprenez la découpe laser, la CNC, la gravure et l’impression grand format', "Formez-vous dans un vrai atelier de fabrication à Abomey-Calavi : impression grand format 3D et UV, découpe laser CO2, CNC, gravure et conception d'enseignes. Programme détaillé, durée et prix indiqués pour chaque formation.", $kw . ', formation, apprentissage, atelier'],
            'realisations' => ['Nos réalisations : enseignes, trophées, plaques et décoration fabriqués par ADJIA', "Photos et vidéos de réalisations sorties de l'atelier ADJIA à Abomey-Calavi : enseignes lumineuses, trophées en acrylique, plaques professionnelles et décoration sur mesure.", $kw . ', réalisations, enseignes, trophées, plaques'],
            'services' => ['Nos services : impression grand format, découpe laser CO2, CNC, gravure', "Cinq savoir-faire industriels au service de vos projets : impression grand format 3D et UV, impression à la demande, découpe laser CO2, découpe CNC, gravure et marquage.", $kw . ', services'],
        ];
        foreach ($rows as $slug => [$title, $desc, $keywords]) {
            DB::table('seo_settings')->updateOrInsert(
                ['slug' => $slug],
                ['title' => $title, 'description' => $desc, 'keywords' => $keywords, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    private function menus(): void
    {
        $names = [
            'home' => ['Home', 'Accueil'],
            'about-us' => ['About us', 'À propos'],
            'blog' => ['Blog', 'Blog'],
            'contact' => ['Contact', 'Contact'],
            'shop' => ['Shop', 'Boutique'],
        ];
        foreach ($names as $slug => [$en, $fr]) {
            DB::table('menus')->where('slug', $slug)->update(['en_name' => $en, 'fr_name' => $fr]);
        }
        // Menus dynamiques : libellés français et liens relatifs (plus d'URL de production codée en dur)
        DB::table('menus')->where('en_name', 'Nos Services')->update(['fr_name' => 'Nos services', 'url' => '/services']);
        DB::table('menus')->where('en_name', 'Formations')->update(['fr_name' => 'Formations', 'url' => '/formations']);
        // Le blog figure dans le menu principal (entrée statique « Blog », affichée par l'en-tête) : on garde son lien relatif.
        DB::table('menus')->where('slug', 'blog')->update(['url' => '/blog']);
        // Entrée « Réalisations » du menu dynamique (idempotent : retrouvée par son nom anglais).
        DB::table('menus')->updateOrInsert(['en_name' => 'Realisations', 'is_static' => 0], ['fr_name' => 'Réalisations', 'url' => '/nos-realisations', 'status' => 1, 'updated_at' => now(), 'created_at' => now()]);
    }

    private function faqs(): void
    {
        $faqs = [
            ["Comment obtenir un devis ?", "Appelez-nous, écrivez sur WhatsApp ou utilisez le formulaire de contact en décrivant votre projet (dimensions, matériau, quantité, délai). Vous recevez un devis détaillé et gratuit sous 24 h ouvrées."],
            ["Quels formats de fichiers acceptez-vous ?", "PDF, AI, EPS, SVG, DXF pour la découpe et la gravure ; PNG ou JPG en haute résolution (300 dpi) pour l'impression. Pas de fichier prêt ? Notre équipe peut le préparer ou vous conseiller."],
            ["Quels matériaux pouvez-vous découper ou graver ?", "Bois, MDF, contreplaqué, acrylique, plexiglass, cuir, verre (gravure), carton et certains métaux pour le marquage. Contactez-nous pour valider un matériau précis."],
            ["Quels sont vos délais de fabrication ?", "De 48 h pour un article simple à 7 jours ouvrés pour une série ou une pièce complexe. Le délai exact figure dans votre devis et dépend de la quantité et de la finition."],
            ["Puis-je commander une seule pièce ?", "Oui. L'impression à la demande permet de produire un exemplaire unique comme une série, sans minimum de commande."],
            ["Comment puis-je payer ?", "Paiement sécurisé en ligne par FedaPay ou KKiaPay (Mobile Money, cartes), ou commande confirmée via WhatsApp avec acompte. Une facture pro forma vous est remise."],
            ["Livrez-vous partout ?", "Nous livrons depuis Abomey-Calavi vers Cotonou et dans tout le Bénin, avec des expéditions possibles vers d'autres pays de la sous-région. Les frais sont indiqués avant validation."],
            ["Puis-je modifier ou annuler ma commande ?", "Une commande peut être modifiée ou annulée tant que la fabrication n'a pas commencé. Passé ce stade, la pièce étant personnalisée, nous étudions chaque cas avec vous."],
            ["Proposez-vous des tarifs pour les entreprises et les revendeurs ?", "Oui : remises sur volume, devis détaillé et facture pro forma, suivi dédié pour les enseignes, trophées, goodies et cadeaux d'entreprise."],
        ];
        foreach ($faqs as [$q, $a]) {
            DB::table('faqs')->updateOrInsert(
                ['question_fr' => $q],
                ['question' => $q, 'answer' => $a, 'answer_fr' => $a, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}
