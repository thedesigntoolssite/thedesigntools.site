"""Generate 1200x630 OpenGraph cards for the three tools.

Built on a square 1200x1200 canvas and cropped, because qlmanage scales an SVG
to fit the square it is given — the established pipeline for this site.

Design follows 7-DESIGN-SYSTEM.md: Space Grotesk for the name, Inter for the
supporting line, the site's own tokens, and a restrained visual that says what
the tool does rather than decorating.
"""
import subprocess, pathlib

INK, SUB, LINE, PAPER, CANVAS, ACCENT = '#171717', '#71717A', '#E6E6E6', '#FFFFFF', '#F7F7F7', '#2454FF'

def wheel_art(cx, cy, r):
    """A colour wheel, drawn as 60 pie slices."""
    import math
    out = []
    for a in range(0, 360, 6):
        r1, r2 = math.radians(a - 3), math.radians(a + 3)
        x1, y1 = cx + r * math.cos(r1), cy + r * math.sin(r1)
        x2, y2 = cx + r * math.cos(r2), cy + r * math.sin(r2)
        out.append(f'<path d="M{cx},{cy} L{x1:.1f},{y1:.1f} A{r},{r} 0 0,1 {x2:.1f},{y2:.1f} Z" '
                   f'fill="hsl({a} 85% 60%)"/>')
    out.append(f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="url(#wash)"/>')
    out.append(f'<circle cx="{cx}" cy="{cy}" r="{r*0.30:.0f}" fill="{PAPER}"/>')
    return ''.join(out)


def contrast_art(x, y, w, h):
    return f'''
    <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="24" fill="{INK}"/>
    <text x="{x+w/2}" y="{y+h*0.44}" text-anchor="middle" font-size="76"
          font-weight="700" fill="#FFFFFF" font-family="Helvetica Neue, Arial">Aa</text>
    <text x="{x+w/2}" y="{y+h*0.72}" text-anchor="middle" font-size="34"
          font-weight="700" fill="#4ADE80" font-family="Helvetica Neue, Arial">14.9 : 1</text>'''


def gradient_art(x, y, w, h):
    return f'''
    <defs><linearGradient id="gr" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0%" stop-color="#5E71E8"/><stop offset="100%" stop-color="#A855F7"/>
    </linearGradient></defs>
    <rect x="{x}" y="{y}" width="{w}" height="{h}" rx="24" fill="url(#gr)"/>'''


CARDS = [
    ('og-palette', 'Colour palette generator',
     'Harmony rules, contrast data, copy-ready CSS.', wheel_art(915, 315, 175)),
    ('og-contrast', 'Colour contrast checker',
     'WCAG AA and AAA, for normal and large text.', contrast_art(740, 150, 350, 330)),
    ('og-gradient', 'CSS gradient generator',
     'Linear, radial and conic. Live preview.', gradient_art(720, 175, 390, 280)),
]

TPL = '''<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="1200" viewBox="0 0 1200 1200"
     font-family="Helvetica Neue, Helvetica, Arial, sans-serif">
  <rect width="1200" height="1200" fill="{canvas}"/>
  <defs><radialGradient id="wash"><stop offset="0%" stop-color="#fff" stop-opacity=".92"/>
    <stop offset="72%" stop-color="#fff" stop-opacity="0"/></radialGradient></defs>
  <g transform="translate(0,285)">
    <rect x="48" y="24" width="1104" height="582" rx="32" fill="{paper}" stroke="{line}" stroke-width="2"/>
    {art}
    <text x="104" y="196" font-size="30" font-weight="700" fill="{accent}" letter-spacing="2.6">FREE BROWSER TOOL</text>
    <text x="104" y="292" font-size="62" font-weight="700" fill="{ink}" letter-spacing="-1.6">{l1}</text>
    <text x="104" y="366" font-size="62" font-weight="700" fill="{ink}" letter-spacing="-1.6">{l2}</text>
    <text x="104" y="436" font-size="30" fill="{sub}">{sub_line}</text>
    <text x="104" y="546" font-size="27" font-weight="700" fill="{ink}">thedesigntools.site</text>
    <text x="104" y="586" font-size="23" fill="{sub}">No signup. Nothing uploaded.</text>
  </g>
</svg>'''

if __name__ == '__main__':
    for name, title, sub_line, art in CARDS:
        words = title.split()
        mid = 2 if len(words) > 2 else 1
        l1, l2 = ' '.join(words[:mid]), ' '.join(words[mid:])
        svg = TPL.format(canvas=CANVAS, paper=PAPER, line=LINE, ink=INK, sub=SUB,
                         accent=ACCENT, art=art, l1=l1, l2=l2, sub_line=sub_line)
        pathlib.Path(f'{name}.svg').write_text(svg, encoding='utf-8')
        subprocess.run(['qlmanage', '-t', '-s', '1200', '-o', '.', f'{name}.svg'],
                       capture_output=True)
        subprocess.run(['sips', '-s', 'format', 'png', f'{name}.svg.png',
                        '--out', f'{name}.png'], capture_output=True)
        subprocess.run(['sips', '-c', '630', '1200', f'{name}.png'], capture_output=True)
        sz = subprocess.run(['sips', '-g', 'pixelWidth', '-g', 'pixelHeight', f'{name}.png'],
                            capture_output=True, text=True).stdout
        print(name, ' '.join(sz.split()[-4:]))
