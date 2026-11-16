"""
Prépare les visuels des nouveaux produits ADJIA : redimensionne (max 1400 px), corrige l'orientation EXIF,
compresse en JPEG progressif et nomme les fichiers d'après le slug du produit (SEO).

Usage : python prepare_product_images.py <dossier_photos_extraites> <public/uploaded_files>
  <dossier_photos_extraites> contient atelier_adjia, image, video20260614122358, video20260614124701.
Idempotent : réécrit les fichiers à chaque exécution.
"""
import glob
import os
import shutil
import sys
from PIL import Image, ImageOps

SRC, DEST = sys.argv[1], sys.argv[2]
SOURCES = ['atelier_adjia', 'image', 'video20260614122358', 'video20260614124701']

# Même ordre que la planche-contact : numéro d'image (1-based) -> fichier
photos = []
for d in SOURCES:
    photos += sorted(glob.glob(os.path.join(SRC, d, '*.jpg')))

# slug du produit -> numéros de photos (la première est l'image principale)
PRODUCTS = {
    'enseigne-exterieure-creusee-lumineuse': [15, 23],
    'enseigne-interieure-circulaire-lumineuse-3d-60-cm': [26, 25],
    'enseigne-interieure-lumineuse-3d-100x50-cm': [28, 29],
    'enseigne-interieure-impression-3d-50x50-cm': [31, 30],
    'signaletique-porte-34x8-cm': [45, 42],
    'roll-up-85x200-cm': [33, 34, 35],
    'enseigne-interieure-3d-non-lumineuse': [36, 37, 38],
    'numeros-de-chambres-hotel': [43, 39, 40, 41, 44],
    'plaque-professionnelle-impression-uv': [46, 32],
    'trophee-personnalise-cristal': [53, 54, 47, 48],
    'trophee-acrylique-sur-mesure': [51, 52, 49, 50, 55],
    'enseigne-3d-lumineuse-interieure': [56, 58],
    'plaque-code-qr': [63, 62, 61, 59, 60],
    'enseigne-exterieure-3d-non-lumineuse': [11, 12],
    'enseigne-totem-double-face-lumineuse': [14, 13],
    'enseigne-exterieure-lumineuse-3d': [16, 17, 24],
    'enseigne-drapeau-circulaire-double-face-lumineuse-70-cm': [18, 20, 19],
    'enseigne-drapeau-double-face-lumineuse': [21, 22],
}
# Vraies photos de l'atelier (n° 1 à 6)
ATELIER = {1: 'atelier-adjia-fabrication-enseigne-sac-a-main-1',
           2: 'atelier-adjia-fabrication-enseigne-sac-a-main-2',
           3: 'atelier-adjia-decoupe-assemblage-enseigne-lumineuse',
           4: 'atelier-adjia-equipe-fabrication-enseigne',
           5: 'atelier-adjia-assemblage-lettres-acrylique',
           6: 'atelier-adjia-pose-enseigne-sac-a-main'}


def save(photo_no, out_path):
    im = ImageOps.exif_transpose(Image.open(photos[photo_no - 1])).convert('RGB')
    im.thumbnail((1400, 1400), Image.LANCZOS)
    os.makedirs(os.path.dirname(out_path), exist_ok=True)
    im.save(out_path, 'JPEG', quality=82, optimize=True, progressive=True)


for slug, nums in PRODUCTS.items():
    for i, n in enumerate(nums, 1):
        save(n, os.path.join(DEST, 'product_image', '%s-%d.jpg' % (slug, i)))
for n, name in ATELIER.items():
    save(n, os.path.join(DEST, 'atelier', name + '.jpg'))

vid = os.path.join(DEST, 'atelier', 'videos')
os.makedirs(vid, exist_ok=True)
k = 0
for d in SOURCES + ['de83680ab1b147198771bb9415df485f']:
    for f in sorted(glob.glob(os.path.join(SRC, d, '*.[mM][pP]4')) + glob.glob(os.path.join(SRC, d, '*.mov'))):
        k += 1
        shutil.copyfile(f, os.path.join(vid, 'atelier-adjia-realisation-%02d%s' % (k, os.path.splitext(f)[1].lower())))
print('images produits:', sum(len(v) for v in PRODUCTS.values()), '| atelier:', len(ATELIER), '| videos:', k)
