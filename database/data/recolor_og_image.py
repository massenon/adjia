"""
Recolore le panneau gauche de l'image Open Graph (fond bleu -> brun bois du logo ADJIA).
Usage : python recolor_og_image.py <image.jpg>
Conserve le texte blanc (anti-crénelage inclus) et la vignette du logo ; la photo de droite n'est pas touchée.
"""
import sys
from PIL import Image

path = sys.argv[1]
im = Image.open(path).convert('RGB')
W, H = im.size
PANEL = 570
LOGO = (60, 60, 375, 177)  # vignette blanche du logo : inchangée
TOP, BOTTOM = (152, 104, 72), (107, 70, 48)  # #986848 -> #6B4630
px = im.load()
for y in range(H):
    t = y / (H - 1)
    base = tuple(TOP[i] + (BOTTOM[i] - TOP[i]) * t for i in range(3))
    ref = px[5, y]  # fond d'origine sur cette ligne
    for x in range(PANEL):
        if LOGO[0] <= x < LOGO[2] and LOGO[1] <= y < LOGO[3]:
            continue
        r, g, b = px[x, y]
        # part de blanc du pixel (texte) par rapport au fond d'origine de la ligne
        a = max(0.0, min(1.0, (r - ref[0]) / max(1, 255 - ref[0])))
        px[x, y] = tuple(int(round(base[i] * (1 - a) + 255 * a)) for i in range(3))
im.save(path, 'JPEG', quality=88, optimize=True, progressive=True)
print('ok', im.size)
