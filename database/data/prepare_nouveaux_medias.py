"""
Prépare les médias de la livraison de décembre 2026 (vidéos et photos de l'atelier ADJIA).

  1. Images de produits : images clés extraites des vidéos (et photos du client), recadrées à 1400 px maximum,
     JPEG progressif, nommées d'après le slug (SEO) : public/uploaded_files/product_image/<slug>-v<N>.jpg
  2. Réalisations : versions web des vidéos uniques (H.264, faststart, son AAC) et affiches
     public/uploaded_files/atelier/videos/{web,posters}/atelier-adjia-realisation-<NN>.{mp4,jpg}
  3. database/data/nouveaux_medias.json : numéro, dimensions et durée de chaque vidéo (lu par RealisationsNouveautesSeeder).

Livraison 2 (décembre 2026, dossier frère « newatelier ») : 4 vidéos de plus (réalisations 43 à 46, placées en tête du manifeste)
et 2 photos de l'atelier extraites de vidéos (database/data/nouvelles_photos.json).

Usage : python prepare_nouveaux_medias.py <dossier_newsproduct> <public/uploaded_files> [--livraison2]
  --livraison2 : ne traite que la livraison 2 et fusionne le manifeste existant (les 29 vidéos déjà encodées restent intactes).
  Le dossier « newatelier » doit se trouver à côté de <dossier_newsproduct>.
Prérequis : ffmpeg et ffprobe dans le PATH, Pillow. Idempotent : réécrit les fichiers à chaque exécution.

Les doublons (même vidéo livrée dans plusieurs dossiers) sont écartés : seule la copie canonique est utilisée.
"""
import json
import os
import subprocess
import sys

from PIL import Image, ImageOps

SRC, DEST = sys.argv[1], sys.argv[2]
SEULEMENT_LIVRAISON_2 = '--livraison2' in sys.argv[3:]
HERE = os.path.dirname(os.path.abspath(__file__))
OLD_WEB = os.path.join(DEST, 'atelier', 'videos', 'web')

# Livraison 2 : numéros 43 à 46, affichés AVANT les précédentes (la plus récente d'abord).
LIVRAISON_2 = '../newatelier/b1df45fd8bda47f388eb03a4dd46f1df/'
VIDEOS_2 = [
    ('hlab_pose', LIVRAISON_2 + '84a845c2-e0f0-45ee-9352-b4dcd75a76aa.MP4'),
    ('pose_nuit', LIVRAISON_2 + '7818cb46-06a2-4328-b311-4cdee7562098.MP4'),
    ('perfume_house', LIVRAISON_2 + 'a4367bdd-4f11-402c-bcf4-c0784f591790.MP4'),
    ('fusion_studio', LIVRAISON_2 + 'b1df45fd-8bda-47f3-88eb-03a4dd46f1df.MP4'),
]
# Photos de l'atelier extraites de vidéos (non publiées comme vidéos) : nom de fichier, vidéo source, position (0 à 1).
PHOTOS_2 = [
    ('atelier-adjia-pose-enseigne-imprimee', LIVRAISON_2 + '6a23a28c-635a-4adc-b59d-f1a560442073.MP4', .4),
    ('atelier-adjia-assemblage-lettres-dorees', LIVRAISON_2 + 'e0cd7bca-02cf-4c82-bb77-0b3fcf5aa22d.MP4', .12),
]

# Vidéos uniques, de la plus récente à la plus ancienne : le rang 1 reçoit le numéro 14 (après les 13 premières réalisations).
# Clé courte => chemin relatif au dossier de livraison.
VIDEOS = [
    ('t25_musique', 'trophee 25000/86de9bc7-46d6-463f-a313-3503063990ad.MP4'),
    ('t25_globe', 'trophee 25000/43b1f421-22df-48be-99f5-a8d5614892bd.MP4'),
    ('t25_etoile', 'trophee 25000/484cc43f-d5d2-450f-b359-d9a63e4ea6fd.MP4'),
    ('t25_emballes', 'trophee 25000/e98d1026-4405-43c3-aff2-21ff4c72f00b.MP4'),
    ('t15_contour', 'trophee 15000/ada572d0-bcb8-4dca-a7e7-9b46052e0b2c.MP4'),
    ('t15_transparent', 'trophee 15000/cccdccb8-d930-462f-80b8-cc87d987d06d.MP4'),
    ('t15_etoiles', 'trophee 15000/e9499147-8419-42d2-9bd7-d86e7de58d01.MP4'),
    ('plaque_a4', 'video20261204105713/VIDEO-2026-12-04-10-57-08.mp4'),
    ('direction_bleu', 'video20261204105631/VIDEO-2026-12-04-10-56-32.mp4'),
    ('direction_cia', 'video20261204105631/VIDEO-2026-12-04-10-56-26.mp4'),
    ('plaque_nominative', 'video20261204105631/VIDEO-2026-12-04-10-56-25.mp4'),
    ('facade_dorure', 'video20261204101524/VIDEO-2026-12-04-10-15-08.mp4'),
    ('lettres_lumineuses', 'video20261204101524/ff9a1e64-1283-463e-a565-99bf98262eb3.MP4'),
    ('panneau_noir_jaune', 'video20261204101524/fbfeb6ed-a6af-4454-bb76-41bb12a465ff.MP4'),
    ('interdit_fumer', 'video20261204101524/e217b13b-8d15-44d7-813b-a267007eabc6.MP4'),
    ('circulaire_pose', 'video20261204101524/de7588ad-2739-419a-b8b7-c6c586973db9.MP4'),
    ('lettres_relief', 'video20261204101524/c7520a02-d04b-40d2-b7e5-6fbfe7dad9a0.MP4'),
    ('structure_metal', 'video20261204101524/b62c1ef2-fa1f-47ad-b88e-707fb98059b2.MP4'),
    ('circulaire_led', 'video20261204101524/91f68eb0-ca6e-4d5f-8851-cf722507113b.MP4'),
    ('figurine_trophees', 'video20261204101524/84375e82-b1f1-4617-a3f2-ae2c8816930d.MP4'),
    ('circulaire_rose', 'video20261204101524/6cd264ff-8407-4030-a8f2-c5deecf56aa5.MP4'),
    ('caisson_logo', 'video20261204101524/4deb6612-ea95-491b-b098-e55d9a28c477.MP4'),
    ('direction_rouge', 'video20261204101524/32619a67-c16d-4b71-b0f4-0616d0cce352.MP4'),
    ('creuse_logo', 'video20261204101524/29611ae8-af10-4f6e-8c2b-57f1f55060cb.MP4'),
    ('facade_doree', 'video20261204101524/2835de65-a323-46a5-a519-7b0956795cb9.MP4'),
    ('direction_verte', 'video20261204101524/129a2de7-3442-4569-8f38-62fde5fbbf2e.MP4'),
    ('drapeau_gobelet', '55b04a7739884df7a79e115ece5f284c/5262c697-9e02-4803-956c-fe81c4d5ce8e.MP4'),
    ('figurines', '55b04a7739884df7a79e115ece5f284c/55b04a77-3988-4df7-a79e-115ece5f284c.MP4'),
    ('drapeau_sandwich', '55b04a7739884df7a79e115ece5f284c/a51aaf47-7acd-4b49-8ecc-f00252d6d8c5.MP4'),
]
# Vidéos déjà en ligne (réalisations 1 à 13) : images clés pour de nouveaux produits.
ANCIENNES = {'imane': '02', 'circulaire_ancienne': '04', 'figurine_docteur': '05', 'koinonia': '06', 'resto': '12', 'cle_de_sol': '13', 'totem': '01'}

# Vidéos écartées (déjà couvertes par une autre copie ou sans rapport avec un produit ADJIA) :
#   doublons des dossiers 55b04a77…, 10-56-27/29/31 et 10-57-08_1/11 ; la boîte de tablette (b0b780ed…) ; Imane Délices (= réalisation 02).

# slug => [(clé vidéo, position dans la vidéo de 0 à 1), …] ; la première image est l'image principale.
IMAGES_VIDEO = {
    'trophee-acrylique-imprime-couleur': [('t25_musique', .35), ('t25_globe', .35), ('t25_etoile', .1), ('cle_de_sol', .35), ('t25_emballes', .1)],
    'trophee-acrylique-sur-mesure': [('t15_contour', .35), ('t15_transparent', .1), ('t15_etoiles', .1), ('t15_transparent', .35)],
    'enseigne-exterieure-lumineuse-3d': [('lettres_lumineuses', .35), ('imane', .6), ('structure_metal', .1)],
    'enseigne-exterieure-creusee-lumineuse': [('creuse_logo', .35), ('caisson_logo', .6)],
    'enseigne-exterieure-3d-non-lumineuse': [('facade_doree', .6), ('lettres_relief', .35), ('facade_dorure', .6)],
    'enseigne-drapeau-double-face-lumineuse': [('drapeau_gobelet', .6), ('drapeau_sandwich', .6), ('koinonia', .35)],
    'figurine-personnalisee-acrylique': [('figurines', .6), ('figurines', .85), ('figurine_trophees', .1), ('figurine_docteur', .35)],
    'enseigne-interieure-circulaire-lumineuse-3d-60-cm': [('circulaire_rose', .35), ('circulaire_led', .35), ('circulaire_pose', .6), ('circulaire_ancienne', .1)],
    'signaletique-porte-34x8-cm': [('direction_cia', .35), ('direction_verte', .6), ('direction_rouge', .6), ('plaque_nominative', .6), ('interdit_fumer', .35)],
    'plaque-professionnelle-impression-uv': [('plaque_a4', .35), ('resto', .35)],
    'plaque-professionnelle-a3-impression-uv': [('plaque_a4', .6), ('resto', .6)],
    'enseigne-totem-double-face-lumineuse': [('totem', .6)],
}
# slug => photos du client (dossier, fichier), recadrées comme les images vidéo
IMAGES_PHOTO = {
    'trophee-personnalise-cristal': [('Gmail', 'PHOTO-2026-12-04-11-27-41.jpg'), ('Gmail', 'PHOTO-2026-12-04-11-27-44.jpg'), ('Gmail', 'PHOTO-2026-12-04-11-27-43.jpg')],
}


def chemin_video(cle):
    if cle in ANCIENNES:
        return os.path.join(OLD_WEB, 'atelier-adjia-realisation-%s.mp4' % ANCIENNES[cle])
    return os.path.join(SRC, dict(VIDEOS + VIDEOS_2)[cle])


def sonde(chemin, champs):
    sortie = subprocess.check_output(['ffprobe', '-v', 'error', '-select_streams', 'v:0', '-show_entries', champs, '-of', 'json', chemin])
    return json.loads(sortie)


def duree(chemin):
    return float(json.loads(subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'json', chemin]))['format']['duration'])


def image_jpeg(im, sortie):
    im = ImageOps.exif_transpose(im).convert('RGB')
    im.thumbnail((1400, 1400), Image.LANCZOS)
    os.makedirs(os.path.dirname(sortie), exist_ok=True)
    im.save(sortie, 'JPEG', quality=84, optimize=True, progressive=True)


def image_cle(cle, position, sortie):
    video = chemin_video(cle)
    temporaire = sortie + '.png'
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-ss', '%.3f' % (duree(video) * position), '-i', video, '-frames:v', '1', temporaire], check=True)
    with Image.open(temporaire) as im:
        image_jpeg(im, sortie)
    os.remove(temporaire)


def encoder(cle, relatif, numero):
    nom = 'atelier-adjia-realisation-%02d' % numero
    web = os.path.join(OLD_WEB, nom + '.mp4')
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', os.path.join(SRC, relatif), '-map', '0:v:0', '-map', '0:a:0?', '-c:v', 'libx264', '-crf', '28', '-preset', 'medium',
                    '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '64k', '-movflags', '+faststart', web], check=True)
    image_cle(cle, 0.4, os.path.join(DEST, 'atelier', 'videos', 'posters', nom + '.jpg'))
    flux = sonde(web, 'stream=width,height')['streams'][0]
    print(nom, flux['width'], flux['height'])
    return {'numero': numero, 'cle': cle, 'largeur': flux['width'], 'hauteur': flux['height'], 'duree': round(duree(web), 1)}


def photos_2():
    resultat = []
    for nom, relatif, position in PHOTOS_2:
        sortie = os.path.join(DEST, 'atelier', nom + '.jpg')
        temporaire = sortie + '.png'
        video = os.path.join(SRC, relatif)
        subprocess.run(['ffmpeg', '-v', 'error', '-y', '-ss', '%.3f' % (duree(video) * position), '-i', video, '-frames:v', '1', temporaire], check=True)
        with Image.open(temporaire) as im:
            image_jpeg(im, sortie)
        os.remove(temporaire)
        with Image.open(sortie) as im:
            resultat.append({'nom': nom, 'largeur': im.width, 'hauteur': im.height})
    with open(os.path.join(HERE, 'nouvelles_photos.json'), 'w', encoding='utf-8') as f:
        json.dump(resultat, f, ensure_ascii=False, indent=2)


def main():
    manifeste_2 = [encoder(cle, relatif, 43 + rang) for rang, (cle, relatif) in enumerate(VIDEOS_2)]
    photos_2()
    chemin_manifeste = os.path.join(HERE, 'nouveaux_medias.json')

    if SEULEMENT_LIVRAISON_2:
        with open(chemin_manifeste, encoding='utf-8') as f:
            manifeste_1 = [m for m in json.load(f) if m['numero'] < 43]
    else:
        produits = os.path.join(DEST, 'product_image')
        for slug, images in IMAGES_VIDEO.items():
            for rang, (cle, position) in enumerate(images, 1):
                image_cle(cle, position, os.path.join(produits, '%s-v%d.jpg' % (slug, rang)))
        for slug, photos in IMAGES_PHOTO.items():
            for rang, (dossier, fichier) in enumerate(photos, 1):
                with Image.open(os.path.join(SRC, dossier, fichier)) as im:
                    image_jpeg(im, os.path.join(produits, '%s-v%d.jpg' % (slug, rang)))
        manifeste_1 = [encoder(cle, relatif, 14 + rang) for rang, (cle, relatif) in enumerate(VIDEOS)]

    # Ordre d'affichage : la livraison la plus récente d'abord.
    with open(chemin_manifeste, 'w', encoding='utf-8') as f:
        json.dump(manifeste_2 + manifeste_1, f, ensure_ascii=False, indent=2)


main()
