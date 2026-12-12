"""Builds the product pictures: customer photos (background removed) where one fits, drawings otherwise,
and the logo in the corner of every picture.

Usage: python3 tools/compose-product-images.py tools/product-names.json tools/photos public/img/products public/img/logo-mark-dark.png
Run tools/draw-product-images.js first: it writes the drawings that are used when no photo fits.
"""
import json, re, sys
from PIL import Image, ImageFilter

names, photos, out, logo_path = sys.argv[1:5]
W, H = 480, 360
logo = Image.open(logo_path).convert('RGBA')

# First matching rule wins. Items not listed keep their drawing.
RULES = [
    ('iced', r'^iced |frappe|affogato'),
    ('cocoa', r'hot chocolate|sahlab'),
    ('cappuccino', r'cappuccino|flat white|french|instant coffee with milk|3-in-1'),
    ('latte-top', r'^latte|spanish latte|^mocha|caramel macchiato|matcha'),
    ('espresso', r'espresso|ristretto|americano|instant coffee black|turkish|cortado|macchiato'),
]

def slug(s):
    return re.sub(r'[\s-]+', '-', re.sub(r'[^a-z0-9\s-]', ' ', s.lower()).strip())

def stamp(canvas):
    size = int(W * 0.17)
    mark = logo.resize((size, size), Image.LANCZOS)
    canvas.alpha_composite(mark, (W - size - 12, H - size - 10))
    return canvas

def photo(kind):
    cut = Image.open(f'{photos}/{kind}.png').convert('RGBA')
    box_w, box_h = int(W * 0.84), int(H * 0.88)
    scale = min(box_w / cut.width, box_h / cut.height)
    cut = cut.resize((max(1, int(cut.width * scale)), max(1, int(cut.height * scale))), Image.LANCZOS)
    canvas = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    x, y = (W - cut.width) // 2, (H - cut.height) // 2
    # a soft contact shadow under the item
    shadow = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    ellipse = Image.new('L', (W, H), 0)
    from PIL import ImageDraw
    ImageDraw.Draw(ellipse).ellipse((x + cut.width * .12, y + cut.height - 16, x + cut.width * .88, y + cut.height + 4), fill=70)
    shadow.putalpha(ellipse.filter(ImageFilter.GaussianBlur(7)))
    canvas.alpha_composite(shadow)
    canvas.alpha_composite(cut, (x, y))
    return canvas

used = {}
for name in json.load(open(names)):
    key = name.lower()
    kind = next((k for k, pattern in RULES if re.search(pattern, key)), None)
    target = f'{out}/{slug(name)}.webp'
    canvas = photo(kind) if kind else Image.open(target).convert('RGBA')
    if kind:
        used[kind] = used.get(kind, 0) + 1
    stamp(canvas).save(target, 'WEBP', quality=88)
placeholder = f'{out}/placeholder.webp'
stamp(Image.open(placeholder).convert('RGBA')).save(placeholder, 'WEBP', quality=88)
print(used, sum(used.values()), 'photos of', len(json.load(open(names))))
