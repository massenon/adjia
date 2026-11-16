<?php

/**
 * Reclassement et réécriture du catalogue hérité (import d'annonces marketplace) — voir docs/CATALOGUE.md.
 *
 * 'marques'   : marques « occasions » (clé => [nom, slug]).
 * 'gabarits'  : arguments FAB et fiche technique communs à une famille de produits.
 * 'produits'  : id hérité => [cat, marque, nom (court, français), gabarit, accroche].
 *               Le slug SEO est déduit du nom. Prix et images viennent de adjia_catalogue_snapshot.php.
 * 'doublons'  : ids passés à Status=0 (même photo principale qu'une autre ligne, ou variante quasi identique
 *               d'une fiche conservée). Rien n'est supprimé.
 */
return [
    'marques' => [
        'anniversaire' => ["Cadeaux d'anniversaire", 'cadeaux-d-anniversaire'],
        'perso' => ['Cadeaux personnalisés', 'cadeaux-personnalises'],
        'mariage' => ['Cadeaux de mariage', 'cadeaux-de-mariage'],
        'valentin' => ['Cadeaux de Saint Valentin', 'cadeaux-de-saint-valentin'],
        'deco' => ['Cadeaux de décoration de maison', 'cadeaux-de-decoration-de-maison'],
        'enseignes' => ['Enseignes et signalétique', 'enseignes-signaletique'],
        'trophees' => ['Trophées et récompenses', 'trophees-recompenses'],
    ],

    'existants_marques' => [98 => 'perso', 103 => 'perso', 105 => 'perso', 107 => 'perso', 109 => 'deco', 110 => 'deco',
        111 => 'enseignes', 112 => 'deco', 113 => 'trophees', 114 => 'perso'],

    'doublons' => [7, 11, 20, 28, 31, 33, 38, 39, 40, 45, 46, 48, 53, 56, 59, 65, 67, 73, 89],

    'gabarits' => [
        'deco_table' => [
            'atouts' => [['Découpe laser sur mesure', 'vos prénoms, votre date ou votre message reproduits avec précision'], ['Pièce à poser', 'elle habille une table, un buffet ou une étagère sans fixation'], ['Cadeau unique', 'fabriqué à la demande, il ne ressemble à aucun autre']],
            'fiche' => ['Matière' => 'Bois, acrylique ou métal selon le modèle', 'Personnalisation' => 'Prénoms, date, message', 'Usage' => 'Décoration à poser'],
        ],
        'livre_or' => [
            'atouts' => [['Cœurs en bois à signer', 'chaque invité laisse un mot, un souvenir à garder'], ['Présentation soignée', 'un décor de cérémonie qui se remarque dès l’entrée de la salle'], ['Personnalisé à vos prénoms', 'un souvenir à votre image, à exposer ensuite chez vous']],
            'fiche' => ['Matière' => 'Bois', 'Personnalisation' => 'Prénoms, date, message d’accueil', 'Usage' => 'Mariage, baby shower, anniversaire'],
        ],
        'horloge' => [
            'atouts' => [['Découpe précise', 'un cadran aux lignes nettes qui devient la pièce forte du mur'], ['Matériaux choisis', 'bois ou métal noir pour s’accorder à votre salon'], ['Mécanisme à quartz', 'une heure fiable au quotidien, sans réglage compliqué']],
            'fiche' => ['Usage' => 'Décoration murale', 'Matière' => 'Bois ou métal selon le modèle', 'Personnalisation' => 'Finition, chiffres ou prénoms sur demande'],
        ],
        'porte_cles_inox' => [
            'atouts' => [['Inox gravé', 'un texte ou une photo nets qui ne s’effacent pas'], ['Personnalisation au choix', 'prénom, message ou portrait, selon votre idée'], ['Petit format, grande émotion', 'le cadeau parfait pour un anniversaire, une fête des mères ou des pères']],
            'fiche' => ['Matière' => 'Acier inoxydable', 'Personnalisation' => 'Gravure de texte ou de photo', 'Usage' => 'Porte-clés, cadeau'],
        ],
        'porte_cles_fantaisie' => [
            'atouts' => [['Initiale colorée', 'votre lettre en vedette, aux reflets irisés'], ['Pampille et mousqueton', 'il s’accroche aussi bien aux clés qu’au sac'], ['Cadeau à petit prix', 'une attention qui fait plaisir à coup sûr']],
            'fiche' => ['Matière' => 'Résine et métal', 'Personnalisation' => 'Lettre au choix', 'Usage' => 'Porte-clés, bijou de sac'],
        ],
        'porte_cles_photo' => [
            'atouts' => [['Photo imprimée', 'vos visages préférés toujours avec vous'], ['Format rond léger', 'il ne pèse rien dans la poche ou au bout du trousseau'], ['Fabrication à la demande', 'vos photos, votre sélection, votre idée']],
            'fiche' => ['Personnalisation' => 'Photo au choix', 'Procédé' => 'Impression par sublimation', 'Usage' => 'Porte-clés, cadeau'],
        ],
        'pochette' => [
            'atouts' => [['Photo ou initiale', 'votre téléphone ne ressemble plus à aucun autre'], ['Modèles variés', 'dites-nous la marque et le modèle de votre téléphone'], ['Cadeau à petit prix', 'efficace pour un anniversaire ou une fête']],
            'fiche' => ['Personnalisation' => 'Photo, initiale, message', 'Compatibilité' => 'Selon le modèle de téléphone'],
        ],
        'calendrier_table' => [
            'atouts' => [['Calendrier gravé à votre date', 'un jour important mis en valeur sur votre bureau ou votre buffet'], ['Support acrylique et base en bois', 'un objet élégant qui tient debout tout seul'], ['Photo et prénoms à votre choix', 'un souvenir personnalisé qui se renouvelle d’année en année']],
            'fiche' => ['Matière' => 'Acrylique, base en bois', 'Personnalisation' => 'Date, prénoms, photo', 'Usage' => 'Objet de table ou de bureau'],
        ],
        'cadre_calendrier' => [
            'atouts' => [['Date importante mise en scène', 'mariage, naissance, rencontre : un jour inoubliable devant vos yeux'], ['Prénoms et mois personnalisés', 'un cadre conçu pour vous, pas pour tout le monde'], ['Cadre prêt à poser ou à accrocher', 'il trouve sa place sur un meuble ou un mur']],
            'fiche' => ['Matière' => 'Bois ou acrylique selon le modèle', 'Personnalisation' => 'Prénoms, mois, date', 'Usage' => 'Décoration, cadeau'],
        ],
        'plaque_anniversaire' => [
            'atouts' => [['Texte gravé ou imprimé', 'votre message d’amour ou de reconnaissance, net et durable'], ['Acrylique transparent', 'un rendu cristallin qui capte la lumière'], ['Format à poser', 'sur une étagère, un buffet ou une table de fête']],
            'fiche' => ['Matière' => 'Acrylique', 'Personnalisation' => 'Prénoms, date, message', 'Usage' => 'Anniversaire de mariage, fête, cadeau'],
        ],
        'lampe_photo' => [
            'atouts' => [['Gravure de votre photo', 'un portrait lumineux, tracé sur acrylique transparent'], ['Base en bois avec LED', 'une lumière douce qui crée une ambiance chaleureuse'], ['Prénoms et message gravés', 'un cadeau d’amour qui ne ressemble à aucun autre']],
            'fiche' => ['Matière' => 'Acrylique transparent, base en bois', 'Éclairage' => 'LED, alimentation USB', 'Personnalisation' => 'Photo, prénoms, date ou message'],
        ],
        'lampe_coeur' => [
            'atouts' => [['Motif gravé', 'un décor lumineux d’une grande délicatesse'], ['Base en bois avec LED', 'une lumière douce, idéale en veilleuse de chambre ou de salon'], ['Prénoms gravés', 'un cadeau d’amour ou d’anniversaire qui compte']],
            'fiche' => ['Matière' => 'Acrylique transparent ou bois, base en bois', 'Éclairage' => 'LED, alimentation USB', 'Personnalisation' => 'Prénoms, date, message'],
        ],
        'infini' => [
            'atouts' => [['Symbole de l’infini découpé', 'un message d’amour éternel pour un couple ou une famille'], ['Prénoms intégrés', 'chaque lettre est découpée à votre demande'], ['Fabrication sur mesure', 'taille et couleur adaptées à votre intérieur']],
            'fiche' => ['Matière' => 'Bois, métal ou PVC selon le modèle', 'Personnalisation' => 'Prénoms, date', 'Usage' => 'Décoration murale ou à poser'],
        ],
        'mot_bois' => [
            'atouts' => [['Lettres en bois découpées', 'un mot qui prend de la place et du relief'], ['Prénoms intégrés', 'maman, parrain, famille, love : à vous de choisir'], ['Couleurs au choix', 'une finition qui s’accorde à votre intérieur']],
            'fiche' => ['Matière' => 'Bois', 'Personnalisation' => 'Mot, prénoms, couleurs', 'Usage' => 'Décoration à poser'],
        ],
        'deco_mur_metal' => [
            'atouts' => [['Métal découpé au laser', 'des lignes nettes qui font ressortir le mur'], ['Pose simple', 'prête à accrocher, sans cadre ni encadrement'], ['Composition au choix', 'pièce unique ou triptyque, adaptée à votre mur']],
            'fiche' => ['Matière' => 'Métal découpé au laser', 'Usage' => 'Décoration murale', 'Finition' => 'Noir mat'],
        ],
        'cadre_couple' => [
            'atouts' => [['Personnalisation du motif', 'prénoms et date inscrits à votre demande pour marquer le moment'], ['Style sobre et romantique', 'une décoration d’amour qui s’intègre à toutes les chambres'], ['Prêt à poser ou à accrocher', 'un cadeau qui trouve sa place sur une commode ou un mur']],
            'fiche' => ['Personnalisation' => 'Prénoms, date, motif', 'Usage' => 'Décoration, cadeau d’amour', 'Occasions' => 'Mariage, Saint-Valentin, anniversaire de couple'],
        ],
        'tableau_arbre' => [
            'atouts' => [['Arbre de vie découpé', 'un symbole fort pour réunir les prénoms de toute la famille'], ['Prénoms personnalisés', 'chaque feuille ou cœur porte un prénom à votre choix'], ['Construction en couches', 'du relief et de la profondeur pour un rendu élégant']],
            'fiche' => ['Matière' => 'Bois, acrylique ou métal selon le modèle', 'Personnalisation' => 'Prénoms, message', 'Usage' => 'Décoration murale'],
        ],
        'panneau_bois' => [
            'atouts' => [['Panneau en bois superposé', 'plusieurs couches pour un vrai relief 3D'], ['Cœurs et prénoms gravés', 'toute la famille réunie sur un seul panneau'], ['Format à poser ou à accrocher', 'un cadeau de fête des mères, de naissance ou de mariage']],
            'fiche' => ['Matière' => 'Bois', 'Personnalisation' => 'Prénoms, date, message', 'Usage' => 'Décoration'],
        ],
        'carte_monde' => [
            'atouts' => [['Carte du monde gravée', 'vos voyages, votre histoire, ou le cadeau parfait pour un couple'], ['Prénoms et date personnalisés', 'un souvenir qui raconte votre aventure'], ['Cadre en bois', 'prêt à accrocher ou à offrir']],
            'fiche' => ['Matière' => 'Bois', 'Personnalisation' => 'Prénoms, date, lieu', 'Usage' => 'Décoration murale, cadeau de mariage'],
        ],
        'dessous_verre' => [
            'atouts' => [['Bois ajouré à la découpe laser', 'un motif délicat qui orne vos tables de fête'], ['Prénoms et date', 'un petit cadeau de remerciement à offrir à chaque invité'], ['Fabrication en série', 'quantité adaptée à votre événement, devis sur WhatsApp']],
            'fiche' => ['Matière' => 'Bois', 'Personnalisation' => 'Prénoms, date', 'Usage' => 'Dessous de verre, cadeau d’invité'],
        ],
        'banc_shots' => [
            'atouts' => [['Banc en bois gravé', 'un service original qui lance la fête dès le premier verre'], ['Verres à shot inclus', 'prêt à l’emploi dès la livraison'], ['Message gravé à votre demande', 'anniversaire, mariage ou cadeau d’entreprise']],
            'fiche' => ['Matière' => 'Bois, verre', 'Personnalisation' => 'Gravure du message', 'Contenu' => 'Banc et verres'],
        ],
    ],

    'produits' => [
        // 1 — Décoration 3D personnalisée
        1 => [1, 'mariage', 'Décoration cœur géométrique en cuivre, prénoms et date', 'deco_table', "Vos deux prénoms et votre date, dessinés en fils de cuivre dans un cœur géométrique : la pièce maîtresse d'un mariage ou d'un anniversaire de couple."],
        2 => [1, 'perso', 'Banc à verres à shot en bois gravé, verres inclus', 'banc_shots', "Servez vos shots sur un banc en bois gravé à votre message : l'objet qui lance la fête dès l'apéritif."],
        63 => [1, 'mariage', 'Dessous de verre en bois ajouré, prénoms et date', 'dessous_verre', "Un dessous de verre ajouré à vos prénoms et à votre date : le petit cadeau de mariage que vos invités garderont."],
        70 => [1, 'mariage', 'Livre d’or de mariage alternatif en cercle de cœurs', 'livre_or', "Chaque invité dépose un cœur en bois signé de sa main : votre cérémonie garde un souvenir plus vivant qu'un livre d'or classique."],
        71 => [1, 'mariage', 'Livre d’or de mariage en cœur, boîte à messages en bois', 'livre_or', "Un grand cœur de bois transparent où glisser des vœux : la boîte à messages qui remplace le livre d'or de votre mariage ou de votre baby shower."],
        // 5 — Horloges
        4 => [5, 'deco', 'Horloge murale en bois, chiffres et fissure dorée', 'horloge', "Une fissure dorée qui traverse le bois : une horloge murale qui raconte déjà une histoire avant même de donner l'heure."],
        5 => [5, 'deco', 'Horloge murale grande tranche de bois d’olivier', 'horloge', "Chaque tranche d'olivier est unique, veinée de résine claire : une horloge murale qui ressemble à une œuvre d'art naturelle."],
        69 => [5, 'deco', 'Horloge murale en bois, chiffres romains dorés', 'horloge', "Des chiffres romains dorés sur un cadran de bois : l'élégance classique qui habille un salon, un bureau ou une entrée."],
        74 => [5, 'deco', 'Horloge murale en bois ajourée, grand format', 'horloge', "Un cadran ajouré en bois, fait main : une grande horloge qui donne du caractère à un mur nu."],
        75 => [5, 'deco', 'Horloge murale carrée en bois et métal noir', 'horloge', "Un carré arrondi en métal noir, un cœur de bois clair : l'horloge moderne qui s'accorde avec tous les salons."],
        76 => [5, 'deco', 'Horloge murale arbre en métal découpé', 'horloge', "Un arbre en métal noir dont les branches encadrent le cadran : le mur de votre salon devient une composition."],
        77 => [5, 'deco', 'Horloge murale noire, chiffres romains dorés', 'horloge', "Noir et or, chiffres romains en relief : l'horloge qui apporte une touche de luxe discret à votre intérieur."],
        92 => [5, 'deco', 'Horloge murale minimaliste en métal noir', 'horloge', "Un anneau de métal noir et deux aiguilles : l'horloge minimaliste pour un mur sobre et contemporain."],
        93 => [5, 'deco', 'Horloge murale géométrique en métal noir', 'horloge', "Des lignes croisées en métal noir dessinent le cadran : une horloge d'artiste, simple et graphique."],
        94 => [5, 'deco', 'Horloge murale découpée à votre prénom', 'horloge', "Votre prénom découpé dans un cercle de métal noir : une horloge murale à votre signature, pour un salon ou un cabinet."],
        // 6 — Coques et pochettes
        106 => [6, 'perso', 'Pochette de téléphone avec votre photo', 'pochette', "Votre plus belle photo, votre initiale ou votre message sur la coque de votre téléphone : vous ne la confondrez plus avec une autre."],
        // 7 — Porte-clés
        82 => [7, 'perso', 'Porte-clés inox « On t’aime Maman », gravé', 'porte_cles_inox', "Maman, Mamie, Papa, Papi : un porte-clés gravé de leur nom et de petits personnages pour chaque enfant. Le cadeau de fête des mères ou des pères."],
        83 => [7, 'perso', 'Porte-clés photo en inox brossé', 'porte_cles_inox', "Le sourire d'un enfant, la complicité d'un couple : votre photo gravée dans l'inox, toujours avec vous."],
        85 => [7, 'perso', 'Porte-clés photo double face en inox', 'porte_cles_inox', "Votre photo d'un côté, un message gravé de l'autre : un porte-clés double face qui dit tout ce qu'on n'ose pas toujours dire."],
        87 => [7, 'perso', 'Porte-clés gravé pour papa, en inox', 'porte_cles_inox', "Quelques mots gravés pour dire merci à papa : le petit cadeau qui reste dans sa poche et dans son cœur."],
        88 => [7, 'perso', 'Porte-clés puzzle « nouvelle maison », set de deux', 'porte_cles_inox', "Deux moitiés de puzzle qui s'emboîtent : le cadeau de crémaillère ou de couple pour fêter une nouvelle maison ensemble."],
        90 => [7, 'perso', 'Porte-clés lettre en résine, papillon et pampille', 'porte_cles_fantaisie', "Une lettre en résine irisée, un papillon, une pampille : votre initiale accroche le regard au bout de votre trousseau."],
        91 => [7, 'perso', 'Porte-clés initiale en résine pailletée', 'porte_cles_fantaisie', "Toutes les lettres, toutes les couleurs : l'initiale pailletée qui habille un sac ou un trousseau avec fantaisie."],
        97 => [7, 'perso', 'Porte-clés photo rond par sublimation', 'porte_cles_photo', "Une photo de famille, d'amis ou de votre enfant, imprimée sur un porte-clés rond coloré : un cadeau qui fait sourire."],
        // 9 — Calendriers et photos de table
        36 => [9, 'mariage', 'Calendrier de table lumineux en cœur, date de mariage', 'calendrier_table', "Votre date de mariage entourée d'un cœur lumineux : un calendrier de table qui illumine la soirée comme l'anniversaire."],
        47 => [9, 'valentin', 'Calendrier de table lumineux avec photo de couple', 'calendrier_table', "Votre photo à côté d'un mois de calendrier où votre jour est marqué : un cadeau lumineux pour fiançailles ou anniversaire de couple."],
        58 => [9, 'valentin', 'Calendrier photo de table lumineux en acrylique', 'calendrier_table', "Une photo, un mois, un cœur sur la date qui compte : un calendrier acrylique avec base lumineuse en bois pour votre bureau."],
        61 => [9, 'mariage', 'Calendrier de table en acrylique, cœurs mariés', 'calendrier_table', "Le calendrier de votre mariage dans un cœur d'acrylique : l'objet de table que les jeunes mariés gardent toute leur vie."],
        // 11 — Décoration murale
        3 => [11, 'mariage', 'Infini en bois à poser, prénoms et date du mariage', 'infini', "Le signe de l'infini découpé dans le bois à vos prénoms : un cadeau de mariage qui accueille même les billets glissés par les invités."],
        16 => [11, 'deco', 'Cadre familial avec cœurs et prénoms', 'infini', "Des cœurs suspendus aux branches, un prénom pour chacun : la famille réunie sur un seul cadre, de « Je t'aime papa » à « On t'aime maman »."],
        18 => [11, 'valentin', 'Infini 3D à poser, prénoms en couleur', 'infini', "Un infini en volume et des prénoms qui se détachent en couleur : la déclaration d'amour à poser sur une étagère."],
        19 => [11, 'valentin', 'Infini mural, prénoms du couple', 'infini', "Deux prénoms reliés par l'infini et un cœur : l'élégante déclaration d'amour pour le mur de votre chambre."],
        21 => [11, 'valentin', 'Cœur infini à poser, prénoms du couple', 'infini', "Deux cœurs enlacés à l'infini, avec vos prénoms au centre : la décoration d'amour qui prend la lumière."],
        42 => [11, 'valentin', 'Décoration murale cœur infini, prénoms du couple', 'infini', "Un cœur, un infini et vos deux prénoms en lettres dorées : un message d'amour à accrocher au mur."],
        49 => [11, 'mariage', 'Décoration murale infini et colombes en métal', 'infini', "Deux colombes perchées sur le signe de l'infini : une décoration de mariage ou d'anniversaire de couple en métal découpé."],
        50 => [11, 'valentin', 'Décoration à poser, couple et signe infini', 'infini', "Un couple qui s'embrasse sous le signe de l'infini, vos prénoms et votre date en dessous : la sculpture romantique à poser."],
        54 => [11, 'mariage', 'Infini en bois pour noces d’or, avec vase', 'infini', "L'infini doré avec un vase de fleurs séchées : le cadeau pour 25, 50 ans de mariage et plus, à offrir en famille."],
        44 => [11, 'perso', 'Mot en bois personnalisé « Parrain » et prénom', 'mot_bois', "Parrain, marraine, maman, mamie : un mot en bois de grande taille, avec le prénom de l'être cher, à poser sur un meuble."],
        57 => [11, 'valentin', 'Mot LOVE en bois, prénoms gravés', 'mot_bois', "LOVE en lettres de bois, vos prénoms gravés dedans : le cadeau d'amour qui prend de la place, dans tous les sens du terme."],
        62 => [11, 'mariage', 'Décoration murale carte du monde en bois, couple', 'carte_monde', "Votre histoire a fait le tour du monde : une carte gravée aux prénoms du couple, à offrir pour un mariage ou un voyage de noces."],
        96 => [11, 'deco', 'Décoration murale géométrique en métal noir', 'deco_mur_metal', "Un grand rectangle, un cercle noir : une sculpture murale en métal qui habille un couloir, une entrée ou un hall."],
        99 => [11, 'deco', 'Triptyque mural arbre en métal découpé', 'deco_mur_metal', "Un arbre en trois panneaux de métal noir : l'œuvre murale qui donne de la hauteur à votre salon."],
        100 => [11, 'deco', 'Triptyque mural zèbre en métal découpé', 'deco_mur_metal', "Un zèbre en trois panneaux de métal noir : l'Afrique en décoration murale, découpée au laser."],
        101 => [11, 'deco', 'Décoration murale zèbre en métal découpé', 'deco_mur_metal', "Le regard d'un zèbre découpé dans le métal : une pièce murale forte pour un salon ou un bureau."],
        // 12 — Cadre couple
        13 => [12, 'valentin', 'Cadre couple, mains enlacées en relief', 'cadre_couple', "Deux mains, un cœur, vos prénoms : un cadre couple en relief pour la Saint-Valentin ou un anniversaire de rencontre."],
        14 => [12, 'valentin', 'Cadre couple, dessin au trait noir', 'cadre_couple', "Un baiser stylisé en ligne noire sur fond blanc : le cadre couple minimaliste qui se glisse dans toutes les chambres."],
        52 => [12, 'valentin', 'Cadre couple, silhouette noire sous cadre doré', 'cadre_couple', "Une silhouette de couple en relief noir sous un cadre doré : un cadeau de mariage qui a de l'allure."],
        41 => [12, 'valentin', 'Cadre couple en cœur, mains entrelacées', 'cadre_couple', "Deux mains entrelacées dans un cœur noir, vos prénoms en dessous : le cadre couple à poser sur la commode."],
        64 => [12, 'valentin', 'Cadre couple en cœur, jours d’amour gravés', 'cadre_couple', "« Aujourd'hui, on s'aime depuis… jours » : un cœur gravé qui compte votre histoire d'amour, avec aimants assortis."],
        // 13 — Tableaux
        15 => [13, 'deco', 'Tableau arbre de vie avec prénoms', 'tableau_arbre', "Un arbre de vie aux racines profondes, un prénom par feuille : le tableau qui réunit votre famille au mur."],
        17 => [13, 'deco', 'Arbre de vie en cercle, prénoms de la famille', 'tableau_arbre', "Un arbre de vie dans un cercle de bois, chaque feuille à un prénom : la décoration qui rassemble les générations."],
        55 => [13, 'deco', 'Cadre arbre généalogique en bois, prénoms', 'tableau_arbre', "Des cœurs en bois suspendus aux branches, un prénom sur chacun : le cadre généalogique idéal pour la fête des mères."],
        60 => [13, 'deco', 'Panneau en bois, cœur et date, relief superposé', 'panneau_bois', "Des couches de bois superposées, des cœurs gravés à vos prénoms et une date : un panneau qui a du relief et du sens."],
        // 14 — Lumières LED
        22 => [14, 'valentin', 'Lampe infinity photo, base en bois', 'lampe_photo', "Votre photo dans un cœur lumineux, vos prénoms sur l'infini : la lampe d'amour à poser sur la table de nuit."],
        23 => [14, 'valentin', 'Lampe LED cœur floral, prénoms gravés', 'lampe_coeur', "Un cœur de fleurs gravé dans l'acrylique, vos prénoms au centre : une lampe d'ambiance pour dire je t'aime."],
        24 => [14, 'valentin', 'Lampe LED illusion 3D, cœurs et prénoms', 'lampe_coeur', "Des cœurs qui flottent dans l'acrylique, un sablier à côté : une lampe 3D qui fait lever les yeux."],
        25 => [14, 'anniversaire', 'Veilleuse infini en bois, nom gravé', 'lampe_coeur', "« You & Me » en lettres de bois qui prennent la lumière : une veilleuse infinie pour un anniversaire de mariage."],
        26 => [14, 'valentin', 'Lampe cœur et photo, message gravé', 'lampe_photo', "Une photo dans un cœur et un « Love » lumineux : la lampe qui garde votre souvenir allumé."],
        29 => [14, 'valentin', 'Veilleuse cœur 3D gravée « Love »', 'lampe_coeur', "Deux cœurs en illusion 3D, vos prénoms gravés : la veilleuse romantique pour la chambre d'un couple."],
        30 => [14, 'valentin', 'Lampe portrait de couple gravé d’après photo', 'lampe_photo', "Votre photo transformée en dessin au trait lumineux : un portrait de couple à allumer le soir."],
        32 => [14, 'anniversaire', 'Lampe portrait au trait gravé d’après photo', 'lampe_photo', "Un cliché de vous deux devenu dessin lumineux : un cadeau d'anniversaire personnel, qui s'allume."],
        34 => [14, 'valentin', 'Veilleuse portrait de couple, gravée sur acrylique', 'lampe_photo', "Un portrait en lumière douce sur socle bois : la veilleuse personnalisée à offrir au couple de votre choix."],
        35 => [14, 'valentin', 'Lampe cœur photo, télécommande et couleurs', 'lampe_photo', "Votre photo dans un cœur, une lumière qui change de couleur au bout de la télécommande : le cadeau d'amour qui s'adapte à l'humeur."],
        37 => [14, 'valentin', 'Veilleuse illustrée couple et ballons-cœurs', 'lampe_coeur', "Un couple dessiné sous des ballons en forme de cœur : une veilleuse tendre pour la chambre ou la table de chevet."],
        43 => [14, 'anniversaire', 'Lampe cadre photo LED, texte gravé', 'lampe_photo', "Un cadre photo qui s'allume, un texte gravé en bas : la lampe d'anniversaire pour lui, pour elle, pour vous deux."],
        // 15 — Cadre calendrier et plaques d'anniversaire
        6 => [15, 'mariage', 'Plaque cœur acrylique, 70 ans de mariage', 'plaque_anniversaire', "Soixante-dix ans d'amour méritent une plaque : un cœur d'acrylique gravé aux prénoms du couple."],
        8 => [15, 'mariage', 'Plaque cœur acrylique, cadeau pour la mère du marié', 'plaque_anniversaire', "Un message sincère gravé dans un cœur d'acrylique fleuri : le cadeau de mariage qui dit merci à la mère du marié."],
        9 => [15, 'mariage', 'Plaque cœur lumineuse, noces de diamant', 'plaque_anniversaire', "Soixante ans de mariage : un cœur d'acrylique sur base en bois lumineuse, aux prénoms du couple."],
        10 => [15, 'mariage', 'Plaque acrylique arche fleurie, noces d’argent', 'plaque_anniversaire', "Vingt-cinq ans de mariage sous une arche de fleurs : une plaque d'acrylique avec un message sur mesure."],
        66 => [15, 'mariage', 'Plaque acrylique carrée, noces d’or', 'plaque_anniversaire', "Cinquante ans côte à côte : une plaque carrée en acrylique et or, gravée aux prénoms des mariés."],
        68 => [15, 'mariage', 'Plaque cœur lumineuse, noces d’or', 'plaque_anniversaire', "Cinquante ans d'amour mis en lumière : un cœur d'acrylique doré sur base en bois lumineuse."],
        12 => [15, 'valentin', 'Cadre calendrier en bois, prénoms et date', 'cadre_calendrier', "Un mois de calendrier en bois gravé, un cœur sur votre jour : le cadre qui garde en vue une date d'amour."],
        51 => [15, 'valentin', 'Cadre calendrier acrylique, date importante et prénoms', 'cadre_calendrier', "Un mois en transparence, un cœur sur la date qui compte : le cadre calendrier à poser ou à accrocher."],
    ],
];
