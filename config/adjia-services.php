<?php

/**
 * Les cinq services ADJIA : source unique pour la page /services, la liste du formulaire de devis et les données structurées.
 * Rien de chiffré ni de nominatif : uniquement des savoir-faire et des matériaux réellement travaillés à l'atelier.
 * `image` : clé de config/atelier.php (photos) ; `video` : clé de config/atelier.php (videos).
 */
return [
    [
        'id' => 'impression',
        'icon' => 'icon-Layout',
        'name' => 'Impression grand format, 3D et UV',
        'short' => 'Impression grand format',
        'intro' => 'De l’affiche grand format à l’objet imprimé en relief, nous reproduisons vos visuels avec précision sur de nombreux supports.',
        'fab' => [
            ['Impression numérique grand format', 'Des visuels nets, sans assemblage visible, pour une enseigne ou une façade qui se lit de loin.'],
            ['Impression UV directe sur supports rigides', 'Des couleurs vives et durables, sans collage ni décollement.'],
            ['Impression 3D de pièces et maquettes', 'Vous validez une forme avant de lancer la fabrication définitive.'],
        ],
        'materials' => ['Bâche', 'Vinyle', 'Panneaux rigides', 'Acrylique'],
        'applications' => ['Enseignes et kakémonos', 'Affichage grand format', 'Décoration d’intérieur', 'Maquettes et objets personnalisés'],
        'image' => 'pose',
        'video' => '08',
        'cta' => 'Demander un devis impression',
    ],
    [
        'id' => 'impression-a-la-demande',
        'icon' => 'icon-Package',
        'name' => 'Impression à la demande',
        'short' => 'Impression à la demande',
        'intro' => 'Produisez uniquement ce dont vous avez besoin : un article unique ou une petite série, personnalisé à votre image.',
        'fab' => [
            ['Personnalisation à l’unité', 'Vous produisez la quantité dont vous avez besoin, pas davantage.'],
            ['Visuels, logos et textes sur mesure', 'Chaque pièce reprend votre identité, sans stock à immobiliser.'],
            ['Petites séries', 'Idéal pour tester un produit ou offrir un cadeau unique.'],
        ],
        'materials' => ['Acrylique imprimé', 'Supports rigides', 'Objets promotionnels'],
        'applications' => ['Trophées et récompenses', 'Cadeaux personnalisés', 'Merchandising', 'Événements et lancements'],
        'image' => 'lettres',
        'video' => '05',
        'cta' => 'Demander un devis personnalisation',
    ],
    [
        'id' => 'decoupe-laser-co2',
        'icon' => 'icon-Lightning',
        'name' => 'Service de découpe au laser CO2',
        'short' => 'Découpe laser CO2',
        'intro' => 'Le laser CO2 découpe avec netteté des formes complexes dans les matériaux non métalliques, avec des finitions propres.',
        'fab' => [
            ['Découpe depuis votre fichier vectoriel', 'Vos formes sont reproduites fidèlement, des lettres aux motifs fins.'],
            ['Chant net et propre', 'Peu de reprise : l’acrylique se découpe avec une finition polie.'],
            ['Prototypes comme séries', 'La même pièce, répétée à l’identique.'],
        ],
        'materials' => ['Acrylique', 'Bois', 'MDF', 'Contreplaqué', 'Carton', 'Cuir'],
        'applications' => ['Lettres et logos découpés', 'Décoration murale', 'Objets de table', 'Maquettes et packaging'],
        'image' => 'decoupe',
        'video' => '02',
        'cta' => 'Demander un devis découpe laser',
    ],
    [
        'id' => 'decoupe-cnc',
        'icon' => 'icon-GearSix',
        'name' => 'Service de découpe CNC',
        'short' => 'Découpe CNC',
        'intro' => 'La fraiseuse CNC taille, creuse et découpe des pièces plus épaisses avec régularité, du motif décoratif à la pièce fonctionnelle.',
        'fab' => [
            ['Fraisage de panneaux et plaques épaisses', 'Des épaisseurs que le laser ne traverse pas.'],
            ['Reliefs et gravures profondes', 'Des enseignes et décors qui prennent du volume.'],
            ['Précision constante', 'Chaque pièce d’une série est identique à la précédente.'],
        ],
        'materials' => ['Panneaux épais', 'Plaques épaisses', 'Bois', 'Acrylique'],
        'applications' => ['Enseignes en relief', 'Pièces d’agencement', 'Mobilier', 'Décors volumétriques'],
        'image' => 'equipe',
        'video' => '06',
        'cta' => 'Demander un devis découpe CNC',
    ],
    [
        'id' => 'gravure-marquage',
        'icon' => 'icon-NotePencil',
        'name' => 'Service de gravure et de marquage',
        'short' => 'Gravure et marquage',
        'intro' => 'Marquez durablement un nom, un logo ou un motif sur vos objets pour un rendu élégant et personnel.',
        'fab' => [
            ['Gravure de logos, textes et motifs', 'Un marquage fin qui ne s’efface pas avec l’usage.'],
            ['Marquage durable', 'Vos pièces restent identifiables dans le temps.'],
            ['Trophées, plaques et accessoires', 'Une touche personnelle sur chaque cadeau d’entreprise.'],
        ],
        'materials' => ['Acrylique', 'Bois', 'Cuir', 'Plaques signalétiques'],
        'applications' => ['Plaques professionnelles', 'Trophées', 'Objets promotionnels', 'Cadeaux d’entreprise'],
        'image' => 'sac2',
        'video' => '12',
        'cta' => 'Demander un devis gravure',
    ],
];
