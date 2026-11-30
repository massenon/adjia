<?php

namespace Database\Seeders;

use App\Models\Chat\ChatKbArticle;
use App\Models\Chat\ChatKbCategory;
use Illuminate\Database\Seeder;

/**
 * Base de connaissances initiale de l'assistant. Idempotent (une clé = un article, créé une seule fois : une réponse
 * déjà modifiée par l'administration n'est jamais écrasée). Rédigée UNIQUEMENT à partir de faits déjà présents dans le
 * projet : FAQ du site, formulaire de devis, modes de paiement, commande WhatsApp, réglages. Les numéros, l'adresse et le
 * délai de livraison sont des variables {{...}} résolues à l'affichage. Chaque article est marqué « à valider » :
 * le gérant doit les relire (Administration > Marketing et SEO > Assistant de chat).
 */
class ChatKbSeeder extends Seeder
{
    private const CATEGORIES = [
        'devis' => 'Devis', 'commande' => 'Commande et achat', 'paiement' => 'Paiement', 'livraison' => 'Livraison et retrait',
        'produits' => 'Produits et personnalisation', 'formations' => 'Formations', 'contact' => 'Contact et suivi',
    ];

    public function run()
    {
        $ordre = 0;
        foreach (self::CATEGORIES as $slug => $nom) {
            ChatKbCategory::firstOrCreate(['slug' => $slug], ['nom' => $nom, 'ordre' => ++$ordre]);
        }
        $ids = ChatKbCategory::pluck('id', 'slug');

        foreach ($this->articles() as $i => $a) {
            ChatKbArticle::firstOrCreate(['cle' => $a['cle']], [
                'categorie_id' => $ids[$a['cat']] ?? null,
                'titre' => $a['titre'],
                'question' => $a['question'],
                'variantes' => $a['variantes'] ?? [],
                'reponse' => $a['reponse'],
                'details' => $a['details'] ?? null,
                'mots_cles' => $a['mots'] ?? [],
                'actions' => $a['actions'] ?? [],
                'langue' => 'fr',
                'statut' => 'publie',
                'priorite' => $a['priorite'] ?? 6,
                'ordre' => $i + 1,
                'a_valider' => true,
            ]);
        }
    }

    /** @return list<array<string, mixed>> */
    private function articles(): array
    {
        $devis = ['type' => 'devis', 'label' => 'Demander un devis'];
        $wa = ['type' => 'whatsapp', 'label' => 'Commander via WhatsApp'];

        return [
            [
                'cle' => 'devis-demander', 'cat' => 'devis', 'priorite' => 8,
                'titre' => 'Demander un devis',
                'question' => 'Comment demander un devis ?',
                'variantes' => ['Je veux un devis', 'Comment obtenir un devis gratuit', 'Demander un devis', 'Je souhaite un devis pour mon projet', 'Faire une demande de devis'],
                'reponse' => "Le devis est détaillé et gratuit. Cliquez sur « Demander un devis », puis indiquez votre nom, votre téléphone ou WhatsApp, le service souhaité, les dimensions ou la quantité et quelques mots sur votre projet. Vous pouvez joindre un logo ou un visuel. Nous vous répondons sous 24 h ouvrées.",
                'details' => "Après l'envoi, un accusé de réception vous est adressé par e-mail si vous avez indiqué une adresse, et vous pouvez poursuivre la conversation sur WhatsApp.",
                'mots' => ['devis', 'gratuit', 'projet', 'chiffrage'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'devis-delai-reponse', 'cat' => 'devis', 'priorite' => 7,
                'titre' => 'Délai de réponse à un devis',
                'question' => 'En combien de temps ai-je mon devis ?',
                'variantes' => ['Quel est le délai pour recevoir un devis', 'Quand vais-je avoir une réponse à ma demande de devis', 'Vous répondez sous combien de temps'],
                'reponse' => "Le site annonce une réponse avec un devis détaillé et gratuit sous 24 h ouvrées. Pour aller plus vite, vous pouvez aussi nous écrire sur WhatsApp au {{whatsapp}}.",
                'mots' => ['devis', 'délai', 'réponse', '24 h'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'devis-fichiers', 'cat' => 'devis', 'priorite' => 7,
                'titre' => 'Fichiers acceptés pour un devis ou une fabrication',
                'question' => 'Quels formats de fichiers acceptez-vous ?',
                'variantes' => ['Quels fichiers puis-je envoyer', 'Format du logo', 'Je n’ai pas de fichier prêt', 'Comment envoyer mon logo', 'Quelle taille de fichier'],
                'reponse' => "Dans la fenêtre de devis, vous pouvez joindre un fichier PDF, PNG, JPG ou SVG de 5 Mo maximum. Pour la découpe et la gravure, nos équipes travaillent avec des fichiers PDF, AI, EPS, SVG ou DXF. Pour l'impression, préférez un PNG ou un JPG en haute résolution (300 dpi).",
                'details' => "Vous n'avez pas de fichier prêt ? Notre équipe peut le préparer ou vous conseiller.",
                'mots' => ['fichier', 'format', 'logo', 'pdf', 'svg', 'dxf', 'illustrator', 'résolution'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'prix-indication', 'cat' => 'devis', 'priorite' => 8,
                'titre' => 'Prix et tarifs',
                'question' => 'Combien coûte une enseigne, un trophée ou une plaque ?',
                'variantes' => ['Quel est le prix', 'Combien pour une enseigne', 'Quels sont vos tarifs', 'Je voudrais un prix pour un trophée', 'Combien ça coûte', 'Prix d’une plaque'],
                'reponse' => "Je ne peux pas annoncer un prix sans connaître votre projet. Les produits de la boutique affichent leur prix (« Dès » lorsqu'il s'agit d'un prix de départ). Pour une fabrication sur mesure, demandez un devis gratuit : vous recevez un chiffrage détaillé sous 24 h ouvrées.",
                'mots' => ['prix', 'tarif', 'coût', 'combien', 'budget', 'enseigne', 'trophée', 'plaque'],
                'actions' => [$devis, ['type' => 'lien', 'label' => 'Voir la boutique', 'url' => '/boutique']],
            ],
            [
                'cle' => 'entreprises-revendeurs', 'cat' => 'devis', 'priorite' => 5,
                'titre' => 'Tarifs pour les entreprises et les revendeurs',
                'question' => 'Proposez-vous des tarifs pour les entreprises et les revendeurs ?',
                'variantes' => ['Remise sur quantité', 'Facture pro forma', 'Cadeaux d’entreprise', 'Commande en gros'],
                'reponse' => "Oui : remises sur volume, devis détaillé et facture pro forma, suivi dédié pour les enseignes, trophées, goodies et cadeaux d'entreprise. Demandez un devis en précisant la quantité souhaitée.",
                'mots' => ['entreprise', 'revendeur', 'volume', 'remise', 'goodies', 'professionnel'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'commande-acheter-en-ligne', 'cat' => 'commande', 'priorite' => 8,
                'titre' => 'Acheter et commander en ligne',
                'question' => 'Comment acheter ou commander sur le site ?',
                'variantes' => ['Comment passer une commande', 'Je veux acheter un produit', 'Comment commander en ligne', 'Acheter sur le site', 'Comment ça marche pour acheter'],
                'reponse' => "Choisissez un produit dans la boutique et ajoutez-le au panier. Ouvrez ensuite le panier, validez la commande et choisissez votre mode de paiement : FedaPay, KKiaPay ou commande par WhatsApp. Pour un produit sur mesure, vous pouvez aussi demander un devis ou nous écrire sur WhatsApp au {{whatsapp}}.",
                'mots' => ['commande', 'acheter', 'panier', 'boutique', 'achat'],
                'actions' => [['type' => 'lien', 'label' => 'Voir la boutique', 'url' => '/boutique'], $wa, $devis],
            ],
            [
                'cle' => 'commande-whatsapp', 'cat' => 'commande', 'priorite' => 9,
                'titre' => 'Commander via WhatsApp',
                'question' => 'Comment commander par WhatsApp ?',
                'variantes' => ['Commande par WhatsApp', 'Je veux commander sur WhatsApp', 'Comment ça marche WhatsApp', 'Passer commande via WhatsApp', 'Envoyer ma commande sur WhatsApp', 'Message WhatsApp prérempli'],
                'reponse' => "Le bouton « Commander via WhatsApp » existe sur la fiche produit, dans le tiroir du panier et sur la page panier. Il ouvre WhatsApp avec un message déjà rédigé qui récapitule vos articles, les quantités et le sous-total : il ne reste qu'à l'envoyer au {{whatsapp}}. À la page de paiement, le choix « WhatsApp » enregistre votre commande « en attente » puis ouvre WhatsApp avec le récapitulatif (articles, total, nom, téléphone, adresse de livraison). Nous confirmons ensuite la commande avec vous.",
                'details' => "Aucun paiement n'est demandé sur le site pour ce mode : la commande est confirmée avec l'équipe sur WhatsApp, avec acompte selon les cas.",
                'mots' => ['whatsapp', 'commande', 'message', 'récapitulatif', 'prérempli'],
                'actions' => [$wa, ['type' => 'lien', 'label' => 'Voir la boutique', 'url' => '/boutique']],
            ],
            [
                'cle' => 'commande-modifier-annuler', 'cat' => 'commande', 'priorite' => 6,
                'titre' => 'Modifier ou annuler une commande',
                'question' => 'Puis-je modifier ou annuler ma commande ?',
                'variantes' => ['Annuler ma commande', 'Changer ma commande', 'Je me suis trompé dans ma commande'],
                'reponse' => "Une commande peut être modifiée ou annulée tant que la fabrication n'a pas commencé. Passé ce stade, la pièce étant personnalisée, nous étudions chaque cas avec vous. Écrivez-nous vite sur WhatsApp au {{whatsapp}}.",
                'mots' => ['annuler', 'modifier', 'commande', 'changer'],
                'actions' => [['type' => 'whatsapp', 'label' => 'Écrire sur WhatsApp']],
            ],
            [
                'cle' => 'commande-une-seule-piece', 'cat' => 'commande', 'priorite' => 5,
                'titre' => 'Commander une seule pièce',
                'question' => 'Puis-je commander une seule pièce ?',
                'variantes' => ['Minimum de commande', 'Un seul exemplaire', 'Petite quantité'],
                'reponse' => "Oui. L'impression à la demande permet de produire un exemplaire unique comme une série, sans minimum de commande.",
                'mots' => ['minimum', 'unique', 'pièce', 'quantité', 'exemplaire'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'paiement-modes', 'cat' => 'paiement', 'priorite' => 8,
                'titre' => 'Modes de paiement',
                'question' => 'Comment puis-je payer ma commande ?',
                'variantes' => ['Quels moyens de paiement', 'Mobile Money', 'Payer par carte', 'Payer avec FedaPay', 'Payer avec KKiaPay', 'Comment payer', 'Puis-je payer à la livraison'],
                'reponse' => "Le paiement en ligne est sécurisé par FedaPay ou KKiaPay (Mobile Money, cartes). Vous pouvez aussi choisir la commande par WhatsApp : la commande est confirmée avec l'équipe, avec un acompte selon les cas. Une facture pro forma vous est remise.",
                'mots' => ['paiement', 'payer', 'fedapay', 'kkiapay', 'mobile money', 'carte', 'facture', 'pro forma', 'proforma', 'acompte'],
                'actions' => [$wa],
            ],
            [
                'cle' => 'paiement-whatsapp', 'cat' => 'paiement', 'priorite' => 8,
                'titre' => 'Payer par WhatsApp',
                'question' => 'Comment payer par WhatsApp ?',
                'variantes' => ['Paiement par WhatsApp', 'Payer via WhatsApp', 'Payer avec WhatsApp'],
                'reponse' => "Il n'y a pas de paiement sur WhatsApp lui-même : en choisissant « WhatsApp » au paiement, votre commande est enregistrée « en attente » et WhatsApp s'ouvre avec le récapitulatif. L'équipe confirme ensuite la commande avec vous (avec un acompte selon les cas) et vous indique comment régler. Pour payer en ligne, choisissez FedaPay ou KKiaPay.",
                'mots' => ['paiement', 'whatsapp', 'payer', 'acompte'],
                'actions' => [$wa],
            ],
            [
                'cle' => 'livraison-zones-delais', 'cat' => 'livraison', 'priorite' => 8,
                'titre' => 'Livraison',
                'question' => 'Livrez-vous partout et en combien de temps ?',
                'variantes' => ['Délai de livraison', 'Frais de livraison', 'Livrez-vous à Cotonou', 'Expédition', 'Livraison dans le pays', 'Quand vais-je recevoir ma commande'],
                'reponse' => "Nous livrons depuis Abomey-Calavi vers Cotonou et dans tout le Bénin, avec des expéditions possibles vers d'autres pays de la sous-région. Les frais sont indiqués avant validation. Le délai de livraison affiché sur le site est de {{delai_livraison}}.",
                'details' => "Pour un produit fabriqué sur mesure, le délai exact figure dans votre devis.",
                'mots' => ['livraison', 'délai', 'frais', 'expédition', 'cotonou', 'bénin'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'fabrication-delais', 'cat' => 'livraison', 'priorite' => 7,
                'titre' => 'Délais de fabrication',
                'question' => 'Quels sont vos délais de fabrication ?',
                'variantes' => ['Combien de temps pour fabriquer', 'Délai pour ma commande personnalisée', 'Quand sera-ce prêt'],
                'reponse' => "Comptez de 48 h pour un article simple jusqu'à 7 jours ouvrés pour une série ou une pièce complexe. Le délai exact figure dans votre devis et dépend de la quantité et de la finition.",
                'mots' => ['fabrication', 'délai', 'prêt', 'jours', 'urgent'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'retrait-atelier', 'cat' => 'livraison', 'priorite' => 6,
                'titre' => 'Retrait à l’atelier ou en boutique',
                'question' => 'Puis-je retirer ma commande à l’atelier ?',
                'variantes' => ['Retrait en boutique', 'Venir chercher ma commande', 'Où est l’atelier', 'Adresse de l’atelier', 'Où êtes-vous situés'],
                'reponse' => "Notre atelier est situé à {{adresse}}. Pour savoir si un retrait est possible pour votre commande et à quel moment passer, contactez-nous au {{telephone}} ou sur WhatsApp au {{whatsapp}}.",
                'mots' => ['retrait', 'atelier', 'boutique', 'adresse', 'venir', 'localisation'],
                'actions' => [['type' => 'lien', 'label' => 'Page contact', 'url' => '/contact'], $wa],
            ],
            [
                'cle' => 'personnalisation-materiaux', 'cat' => 'produits', 'priorite' => 7,
                'titre' => 'Matériaux travaillés',
                'question' => 'Quels matériaux pouvez-vous découper ou graver ?',
                'variantes' => ['Sur quels supports imprimez-vous', 'Travaillez-vous le bois', 'Gravure sur verre', 'Découpe acrylique', 'Quels matériaux'],
                'reponse' => "Nous découpons ou gravons le bois, le MDF, le contreplaqué, l'acrylique et le plexiglass, le cuir, le carton, le verre (gravure) et certains métaux pour le marquage. Contactez-nous pour valider un matériau précis.",
                'details' => "Nos services : impression grand format, 3D et UV ; impression à la demande ; découpe laser CO2 ; découpe CNC ; gravure et marquage.",
                'mots' => ['matériau', 'bois', 'acrylique', 'cuir', 'verre', 'mdf', 'métal', 'découpe', 'gravure', 'laser', 'cnc'],
                'actions' => [$devis, ['type' => 'lien', 'label' => 'Nos services', 'url' => '/services']],
            ],
            [
                'cle' => 'services-atelier', 'cat' => 'produits', 'priorite' => 7,
                'titre' => 'Les services de l’atelier',
                'question' => 'Quels services proposez-vous ?',
                'variantes' => ['Que faites-vous', 'Que fabriquez-vous', 'Vos services', 'Impression, gravure, découpe', 'Présentation de l’atelier'],
                'reponse' => "ADJIA Company est un atelier de fabrication sur mesure à Abomey-Calavi. Cinq services : impression grand format, 3D et UV ; impression à la demande ; découpe laser CO2 ; découpe CNC ; gravure et marquage. Nous réalisons notamment des enseignes, des trophées, des plaques, de la décoration et des porte-clés personnalisés.",
                'mots' => ['services', 'atelier', 'impression', 'découpe', 'gravure', 'fabrication', 'sur mesure'],
                'actions' => [['type' => 'lien', 'label' => 'Nos services', 'url' => '/services'], $devis],
            ],
            [
                'cle' => 'enseignes', 'cat' => 'produits', 'priorite' => 8,
                'titre' => 'Enseignes lumineuses et non lumineuses',
                'question' => 'Faites-vous des enseignes lumineuses ou non lumineuses ?',
                'variantes' => ['Enseigne intérieure', 'Enseigne extérieure', 'Enseigne LED', 'Enseigne pour ma boutique', 'Enseigne en lettres dorées', 'Enseigne en acrylique'],
                'reponse' => "Oui, notre catalogue comprend des enseignes intérieures et extérieures, lumineuses ou non (en acrylique, par exemple). La catégorie « Lumière LED personnalisée » présente nos créations lumineuses. Chaque enseigne est fabriquée sur mesure : demandez un devis en indiquant l'emplacement, les dimensions et si vous la souhaitez lumineuse.",
                'mots' => ['enseigne', 'lumineuse', 'led', 'néon', 'façade', 'boutique', 'intérieure', 'extérieure'],
                'actions' => [$devis, ['type' => 'lien', 'label' => 'Voir la boutique', 'url' => '/boutique']],
            ],
            [
                'cle' => 'trophees', 'cat' => 'produits', 'priorite' => 7,
                'titre' => 'Trophées personnalisés',
                'question' => 'Faites-vous des trophées personnalisés ?',
                'variantes' => ['Trophée sur mesure', 'Récompenses', 'Trophée pour un événement', 'Médailles et trophées', 'Coupe personnalisée'],
                'reponse' => "Oui, nous fabriquons des trophées personnalisés. Consultez la catégorie « Trophées personnalisés » de la boutique ou demandez un devis, en précisant la quantité et le texte ou le logo souhaités.",
                'mots' => ['trophée', 'trophées', 'récompense', 'coupe', 'événement', 'gravure'],
                'actions' => [$devis, ['type' => 'lien', 'label' => 'Voir la boutique', 'url' => '/boutique']],
            ],
            [
                'cle' => 'plaques', 'cat' => 'produits', 'priorite' => 7,
                'titre' => 'Plaques personnalisées et plaques QR',
                'question' => 'Faites-vous des plaques, y compris avec un QR code ?',
                'variantes' => ['Plaque QR', 'Plaque signalétique', 'Plaque en acrylique', 'Plaque de bureau', 'Plaque anniversaire de mariage', 'Plaque avec QR code'],
                'reponse' => "Nous réalisons des plaques en acrylique (plaques cœur ou carrées pour anniversaires de mariage, par exemple) et des plaques signalétiques gravées. Pour une plaque avec QR code ou un format particulier, précisez-le dans votre demande de devis : l'équipe vous confirme ce qui est possible.",
                'mots' => ['plaque', 'qr', 'signalétique', 'acrylique', 'gravée', 'mariage'],
                'actions' => [$devis],
            ],
            [
                'cle' => 'decoration-porte-cles', 'cat' => 'produits', 'priorite' => 5,
                'titre' => 'Décoration et porte-clés personnalisés',
                'question' => 'Quels produits de décoration et porte-clés proposez-vous ?',
                'variantes' => ['Porte-clés personnalisé', 'Décoration murale', 'Cadre personnalisé', 'Horloge murale', 'Tableau personnalisé', 'Cadeau personnalisé'],
                'reponse' => "La boutique propose notamment de la décoration 3D et murale personnalisée, des horloges murales, des cadres et tableaux personnalisés, des porte-clés, des pochettes, des photos et calendriers de table. Parcourez la boutique ou demandez un devis pour un cadeau sur mesure.",
                'mots' => ['décoration', 'porte-clés', 'cadre', 'horloge', 'tableau', 'cadeau', 'pochette', 'calendrier'],
                'actions' => [['type' => 'lien', 'label' => 'Voir la boutique', 'url' => '/boutique'], $devis],
            ],
            [
                'cle' => 'realisations', 'cat' => 'produits', 'priorite' => 4,
                'titre' => 'Exemples de réalisations',
                'question' => 'Où voir vos réalisations ?',
                'variantes' => ['Photos de vos travaux', 'Exemples de projets', 'Portfolio'],
                'reponse' => "Retrouvez des exemples de travaux de l'atelier dans la page « Nos réalisations ».",
                'mots' => ['réalisations', 'exemples', 'photos', 'portfolio', 'projets'],
                'actions' => [['type' => 'lien', 'label' => 'Nos réalisations', 'url' => '/nos-realisations']],
            ],
            [
                'cle' => 'formations-atelier', 'cat' => 'formations', 'priorite' => 8,
                'titre' => 'Formations',
                'question' => 'Proposez-vous des formations ?',
                'variantes' => ['Apprendre la découpe laser', 'Formation gravure', 'Formation CNC', 'Je veux me former', 'S’inscrire à une formation', 'Cours à l’atelier'],
                'reponse' => "Oui, l'atelier propose des formations sur ses métiers (découpe et gravure laser, impression, CNC, enseignes, personnalisation d'objets). Le programme, la durée, le prix et les sessions sont détaillés sur la page de chaque formation, où vous pouvez aussi vous inscrire.",
                'mots' => ['formation', 'apprendre', 'cours', 'stage', 'inscription', 'session'],
                'actions' => [['type' => 'lien', 'label' => 'Voir les formations', 'url' => '/formations']],
            ],
            [
                'cle' => 'suivi-commande', 'cat' => 'contact', 'priorite' => 9,
                'titre' => 'Suivre ma commande',
                'question' => 'Comment suivre ma commande ?',
                'variantes' => ['Où en est ma commande', 'Suivi de commande', 'Statut de ma commande', 'Ma commande est-elle partie', 'Suivre commande'],
                'reponse' => "Pour des raisons de confidentialité, je peux vous donner l'état d'une commande uniquement si vous me donnez son numéro ET le téléphone ou l'e-mail utilisé lors de la commande. Utilisez le bouton ci-dessous. Vous pouvez aussi nous écrire sur WhatsApp au {{whatsapp}}.",
                'mots' => ['suivi', 'commande', 'statut', 'numéro', 'livrée', 'expédiée'],
                'actions' => [['type' => 'suivi', 'label' => 'Suivre ma commande'], ['type' => 'whatsapp', 'label' => 'Écrire sur WhatsApp']],
            ],
            [
                'cle' => 'contact-coordonnees', 'cat' => 'contact', 'priorite' => 8,
                'titre' => 'Contacter ADJIA Company',
                'question' => 'Comment vous contacter ?',
                'variantes' => ['Numéro de téléphone', 'Adresse e-mail', 'Horaires d’ouverture', 'Quels sont vos horaires', 'Vous êtes ouverts quand'],
                'reponse' => "Téléphone : {{telephone}}. WhatsApp : {{whatsapp}}. E-mail : {{email}}. Atelier : {{adresse}}. Les horaires d'ouverture ne sont pas indiqués ici : contactez-nous pour les connaître.",
                'mots' => ['contact', 'téléphone', 'email', 'horaires', 'adresse', 'joindre', 'parler'],
                'actions' => [['type' => 'transfert', 'label' => 'Continuer sur WhatsApp'], ['type' => 'rappel', 'label' => 'Être rappelé']],
            ],
            [
                'cle' => 'humain-conseiller', 'cat' => 'contact', 'priorite' => 8,
                'titre' => 'Parler à un conseiller',
                'question' => 'Je voudrais parler à un conseiller',
                'variantes' => ['Parler à quelqu’un', 'Être rappelé', 'Contacter une personne', 'Je veux parler à un humain', 'Rappelez-moi'],
                'reponse' => "Bien sûr. Vous pouvez continuer la conversation sur WhatsApp avec un résumé de votre demande, laisser votre numéro pour être rappelé, ou demander un devis.",
                'mots' => ['conseiller', 'humain', 'rappel', 'équipe', 'personne'],
                'actions' => [['type' => 'transfert', 'label' => 'Continuer sur WhatsApp'], ['type' => 'rappel', 'label' => 'Être rappelé'], ['type' => 'devis', 'label' => 'Demander un devis']],
            ],
            [
                'cle' => 'garantie-retours', 'cat' => 'contact', 'priorite' => 5,
                'titre' => 'Garantie, retours et remboursements',
                'question' => 'Quelle est la politique de retour ou de garantie ?',
                'variantes' => ['Remboursement', 'Retourner un produit', 'Garantie', 'Produit défectueux', 'Problème avec ma commande', 'Réclamation'],
                'reponse' => "Je n'ai pas d'information précise sur la garantie ni sur les retours : je préfère ne pas me tromper. Avant fabrication, une commande peut être modifiée ou annulée ; ensuite, chaque cas est étudié avec vous. Écrivez-nous sur WhatsApp au {{whatsapp}} ou laissez votre numéro pour être rappelé.",
                'mots' => ['garantie', 'retour', 'remboursement', 'défaut', 'réclamation', 'problème'],
                'actions' => [['type' => 'transfert', 'label' => 'Continuer sur WhatsApp'], ['type' => 'rappel', 'label' => 'Être rappelé']],
            ],
            [
                'cle' => 'produits-voir', 'cat' => 'produits', 'priorite' => 7,
                'titre' => 'Voir les produits',
                'question' => 'Voir les produits de la boutique',
                'variantes' => ['Voir les produits', 'Catalogue', 'Que vendez-vous', 'Vos produits', 'Parcourir la boutique'],
                'reponse' => "Voici notre boutique. Vous pouvez aussi me décrire ce que vous cherchez (enseigne, trophée, plaque, porte-clés, décoration) et je vous montre des produits correspondants.",
                'mots' => ['produits', 'boutique', 'catalogue', 'acheter', 'vendre'],
                'actions' => [['type' => 'lien', 'label' => 'Ouvrir la boutique', 'url' => '/boutique']],
            ],
        ];
    }
}
