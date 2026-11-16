<?php

/**
 * Médias réels de l'atelier ADJIA (fournis par le client) : photos de l'atelier et vidéos de réalisations.
 * Les alt/descriptions décrivent ce qui est effectivement visible (aucun chiffre ni client cité).
 * Les vignettes d'affiche (posters) sont des images extraites des vidéos.
 */
$photo = fn (string $f, int $w, int $h, string $alt) => ['path' => 'uploaded_files/atelier/' . $f . '.jpg', 'width' => $w, 'height' => $h, 'alt' => $alt];
$video = fn (string $n, string $ext, int $pw, int $ph, string $label, string $desc) => [
    'src' => 'uploaded_files/atelier/videos/atelier-adjia-realisation-' . $n . '.' . $ext,
    'type' => $ext === 'mov' ? 'video/quicktime' : 'video/mp4',
    'poster' => 'uploaded_files/atelier/videos/posters/atelier-adjia-realisation-' . $n . '.jpg',
    'width' => $pw, 'height' => $ph, 'label' => $label, 'description' => $desc,
];

return [
    'photos' => [
        'equipe' => $photo('atelier-adjia-equipe-fabrication-enseigne', 960, 1280, "L'équipe ADJIA en gilet dans l'atelier, au travail sur la fabrication d'une enseigne"),
        'lettres' => $photo('atelier-adjia-assemblage-lettres-acrylique', 960, 1280, "Assemblage de lettres en acrylique à l'atelier ADJIA"),
        'decoupe' => $photo('atelier-adjia-decoupe-assemblage-enseigne-lumineuse', 960, 1280, "Découpe et assemblage d'une enseigne lumineuse dans l'atelier ADJIA"),
        'pose' => $photo('atelier-adjia-pose-enseigne-sac-a-main', 960, 1280, "Un technicien ADJIA présente une enseigne en forme de sac à main terminée"),
        'sac1' => $photo('atelier-adjia-fabrication-enseigne-sac-a-main-1', 960, 1280, "Fabrication d'une enseigne lumineuse décorée d'un sac à main, première étape"),
        'sac2' => $photo('atelier-adjia-fabrication-enseigne-sac-a-main-2', 960, 1280, "Fabrication d'une enseigne lumineuse décorée d'un sac à main, finition"),
    ],
    'videos' => [
        '04' => $video('04', 'mp4', 480, 848, "Enseigne circulaire rétroéclairée", "Une enseigne circulaire rétroéclairée fabriquée par ADJIA pour un institut de beauté, vue de près."),
        '02' => $video('02', 'mp4', 576, 1024, "Enseigne lumineuse en lettres découpées", "Enseigne lumineuse en lettres découpées en cours de fabrication dans un grand espace de travail."),
        '03' => $video('03', 'mp4', 576, 1024, "Enseigne imprimée grand format", "Grande enseigne imprimée pour une société d'import-export, présentée avant installation."),
        '05' => $video('05', 'mov', 720, 1280, "Trophée acrylique personnalisé", "Trophée en acrylique imprimé et découpé à la forme, personnalisé avec une photo."),
        '07' => $video('07', 'mp4', 480, 848, "Plaque acrylique transparente", "Plaque en acrylique transparent imprimée, fixée au mur par des entretoises métalliques."),
        '10' => $video('10', 'mp4', 464, 832, "Trophées de festival", "Trophées en acrylique doré et découpés à la forme, personnalisés pour un festival de musique."),
        '11' => $video('11', 'mp4', 480, 848, "Enseigne de façade", "Enseigne de façade imprimée, prise en extérieur avant la pose."),
        '12' => $video('12', 'mp4', 464, 832, "Plaque professionnelle en acrylique", "Plaque professionnelle en acrylique transparent avec coordonnées imprimées."),
        '13' => $video('13', 'mp4', 464, 832, "Trophée en forme de clé de sol", "Trophée musical en acrylique doré posé sur un socle."),
        '06' => $video('06', 'mp4', 464, 832, "Enseigne drapeau double face", "Enseigne drapeau double face fabriquée par ADJIA, présentée sur son support."),
        '08' => $video('08', 'mp4', 480, 848, "Enseigne noire imprimée UV", "Enseigne noire avec impression UV colorée, présentée dans l'atelier."),
    ],
];
