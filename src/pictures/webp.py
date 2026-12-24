"""src/pictures/out/*.png -> assets/img/demo/*.webp, a bit more saturated. Burger layers keep one common frame."""
import glob, os
from PIL import Image, ImageEnhance
here = os.path.dirname(os.path.abspath(__file__)); to = here + '/../../assets/img/demo/'; os.makedirs(to, exist_ok=True)
for f in sorted(glob.glob(here + '/out/*.png')):
    n = os.path.basename(f)[:-4]
    if n == 'm': continue
    im = Image.open(f).convert('RGBA'); a = im.getchannel('A')
    rgb = ImageEnhance.Contrast(ImageEnhance.Color(im.convert('RGB')).enhance({'care': 1.45, 'coffee': 1.0}.get(n, 1.18))).enhance(1.04); rgb.putalpha(a)
    if n[0] == 'l' or n in ('dumb', 'tooth'): rgb = rgb.crop(a.point(lambda v: 255 * (v > 12)).getbbox())  # the rest share a frame with a sibling
    if im.width > 1200: rgb = rgb.resize((1200, round(1200 * im.height / im.width)))
    rgb.save(to + n + '.webp', quality=82, method=6); print(n, rgb.size, os.path.getsize(to + n + '.webp'))
